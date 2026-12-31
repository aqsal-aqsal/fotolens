<?php

namespace App\Http\Controllers;

use App\Enums\ScanVerdict;
use App\Exceptions\GeminiForensicException;
use App\Http\Requests\StoreImageScanRequest;
use App\Models\ImageScan;
use App\Services\ExifExtractorService;
use App\Services\GeminiForensicService;
use App\Services\ImageUploadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImageScanController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService,
        private readonly ExifExtractorService $exifExtractorService,
        private readonly GeminiForensicService $geminiForensicService,
    ) {}

    public function create(): View
    {
        $recentScans = Schema::hasTable('image_scans')
            ? ImageScan::query()->latest()->limit(4)->get()
            : collect();

        $isApiConfigured = trim((string) config('services.gemini.api_key', '')) !== '';
        $activeModel = (string) config('services.gemini.model', 'gemini-3.1-flash-lite');

        return view('scans.create', [
            'recentScans' => $recentScans,
            'isApiConfigured' => $isApiConfigured,
            'activeModel' => $activeModel,
        ]);
    }

    public function store(StoreImageScanRequest $request): RedirectResponse|JsonResponse
    {
        $uploadedFile = $request->file('photo');
        $realTempPath = $uploadedFile?->getRealPath();
        $incomingHash = is_string($realTempPath) && is_readable($realTempPath)
            ? hash_file('sha256', $realTempPath)
            : false;

        if (is_string($incomingHash) && $incomingHash !== '') {
            $cachedScan = ImageScan::query()
                ->where('file_hash', $incomingHash)
                ->latest()
                ->first();

            if ($cachedScan !== null && Storage::disk('public')->exists($cachedScan->image_path)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'cached' => true,
                        'message' => 'Hasil analisis instan ditemukan dari arsip checksum SHA-256.',
                        'redirect_url' => route('scans.show', $cachedScan),
                        'data' => $this->serializeScan($cachedScan),
                    ]);
                }

                return redirect()
                    ->route('scans.show', $cachedScan)
                    ->with('status', 'Hasil analisis instan dimuat dari arsip checksum SHA-256.');
            }
        }

        $uploadedMeta = null;

        try {
            $uploadedMeta = $this->imageUploadService->store($request->file('photo'));

            $exifData = $this->exifExtractorService->extract(
                $uploadedMeta['exif_source_path'],
                $uploadedMeta['mime_type'],
            );

            $exifPromptSummary = $this->exifExtractorService->formatForPrompt($exifData, [
                'original_filename' => $uploadedMeta['original_filename'],
                'mime_type' => $uploadedMeta['mime_type'],
                'image_width' => $uploadedMeta['image_width'],
                'image_height' => $uploadedMeta['image_height'],
                'file_size' => $uploadedMeta['file_size'],
            ]);

            $analysis = $this->geminiForensicService->analyze(
                $uploadedMeta['base64_data'],
                $uploadedMeta['mime_type'],
                $exifPromptSummary,
            );

            $scan = ImageScan::query()->create([
                'original_filename' => $uploadedMeta['original_filename'],
                'image_path' => $uploadedMeta['image_path'],
                'ela_image_path' => $uploadedMeta['ela_image_path'],
                'mime_type' => $uploadedMeta['mime_type'],
                'file_size' => $uploadedMeta['file_size'],
                'image_width' => $uploadedMeta['image_width'],
                'image_height' => $uploadedMeta['image_height'],
                'file_hash' => $uploadedMeta['file_hash'],
                'exif_data' => $exifData,
                'ai_probability_score' => $analysis['ai_probability_score'],
                'edit_probability_score' => $analysis['edit_probability_score'],
                'verdict' => $analysis['verdict'],
                'rubric_breakdown' => $analysis['rubric_breakdown'],
                'detected_anomalies' => $analysis['detected_anomalies'],
                'confidence_note' => $analysis['confidence_note'],
                'model_used' => $analysis['model_used'],
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Analisis forensik foto berhasil diselesaikan.',
                    'redirect_url' => route('scans.show', $scan),
                    'data' => $this->serializeScan($scan),
                ], 201);
            }

            return redirect()
                ->route('scans.show', $scan)
                ->with('status', 'Analisis forensik foto berhasil diselesaikan.');
        } catch (GeminiForensicException $exception) {
            if ($uploadedMeta !== null) {
                $this->imageUploadService->delete($uploadedMeta['image_path']);
                $this->imageUploadService->delete($uploadedMeta['ela_image_path'] ?? null);
            }

            Log::warning('Gemini forensic analysis failed', [
                'category' => $exception->errorCategory,
                'message' => $exception->getMessage(),
            ]);

            if ($request->expectsJson()) {
                $httpStatus = in_array($exception->getCode(), [401, 404, 429, 500, 502, 503, 504], true)
                    ? $exception->getCode()
                    : 502;

                return response()->json([
                    'message' => $exception->getMessage(),
                    'error_category' => $exception->errorCategory,
                ], $httpStatus);
            }

            return back()
                ->withInput()
                ->with('analysis_error', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($uploadedMeta !== null) {
                $this->imageUploadService->delete($uploadedMeta['image_path']);
                $this->imageUploadService->delete($uploadedMeta['ela_image_path'] ?? null);
            }

            Log::error('Unexpected failure during photo scan', [
                'exception' => $exception->getMessage(),
            ]);

            $fallbackMessage = 'Terjadi kendala internal saat memproses foto. Silakan periksa file gambar Anda dan coba kembali.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $fallbackMessage,
                    'error_category' => 'internal_error',
                ], 500);
            }

            return back()
                ->withInput()
                ->with('analysis_error', $fallbackMessage);
        }
    }

    public function show(Request $request, ImageScan $scan): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'data' => $this->serializeScan($scan),
            ]);
        }

        return view('scans.show', [
            'scan' => $scan,
            'rubricLabels' => ImageScan::rubricLabels(),
        ]);
    }

    public function history(Request $request): View
    {
        $requestedVerdict = is_string($request->query('verdict'))
            ? strtoupper(trim($request->query('verdict')))
            : null;

        $activeVerdict = $requestedVerdict !== null
            ? ScanVerdict::tryFrom($requestedVerdict)
            : null;

        $scansQuery = ImageScan::query()->latest();

        if ($activeVerdict !== null) {
            $scansQuery->where('verdict', $activeVerdict->value);
        }

        $scans = $scansQuery->paginate(10)->withQueryString();

        $rawCounts = ImageScan::query()
            ->select('verdict', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('verdict')
            ->pluck('aggregate', 'verdict')
            ->all();

        $countsByVerdict = [];
        $totalCount = 0;

        foreach (ScanVerdict::cases() as $verdictCase) {
            $count = (int) ($rawCounts[$verdictCase->value] ?? 0);
            $countsByVerdict[$verdictCase->value] = $count;
            $totalCount += $count;
        }

        return view('scans.history', [
            'scans' => $scans,
            'activeVerdict' => $activeVerdict,
            'verdicts' => ScanVerdict::cases(),
            'countsByVerdict' => $countsByVerdict,
            'totalCount' => $totalCount,
        ]);
    }

    /**
     * Format scan resource for JSON responses.
     *
     * @return array<string, mixed>
     */
    private function serializeScan(ImageScan $scan): array
    {
        return [
            'id' => $scan->id,
            'public_id' => $scan->public_id,
            'report_code' => strtoupper(substr((string) $scan->public_id, -8)),
            'report_url' => route('scans.show', $scan),
            'original_filename' => $scan->original_filename,
            'image_url' => $scan->imageUrl(),
            'ela_image_url' => $scan->elaImageUrl(),
            'mime_type' => $scan->mime_type,
            'file_size' => $scan->file_size,
            'formatted_file_size' => $scan->formattedFileSize(),
            'image_width' => $scan->image_width,
            'image_height' => $scan->image_height,
            'dimensions_label' => $scan->dimensionsLabel(),
            'file_hash' => $scan->file_hash,
            'ai_probability_score' => $scan->ai_probability_score,
            'edit_probability_score' => $scan->edit_probability_score,
            'verdict' => $scan->verdict->value,
            'verdict_label' => $scan->verdict->label(),
            'verdict_short_label' => $scan->verdict->shortLabel(),
            'verdict_summary' => $scan->verdict->summary(),
            'rubric_breakdown' => $scan->rubric_breakdown,
            'rubric_labels' => ImageScan::rubricLabels(),
            'detected_anomalies' => $scan->detected_anomalies,
            'confidence_note' => $scan->confidence_note,
            'exif_data' => $scan->exif_data,
            'model_used' => $scan->model_used,
            'scanned_at_formatted' => $scan->created_at?->format('d M Y, H:i:s'),
            'created_at' => $scan->created_at?->toIso8601String(),
        ];
    }
}
