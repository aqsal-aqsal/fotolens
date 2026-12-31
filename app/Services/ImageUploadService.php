<?php

namespace App\Services;

use App\Models\ImageScan;
use finfo;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageUploadService
{
    private const MAX_TOTAL_PIXELS = 36_000_000;

    /**
     * Allowed binary MIME types mapped strictly to safe filename extensions.
     *
     * @var array<string, string>
     */
    private const ALLOWED_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly ElaGeneratorService $elaGeneratorService,
    ) {}

    /**
     * Validate binary headers, preserve original bytes in memory for forensic analysis,
     * generate an ELA heatmap, and store a compact GD-reencoded WebP preview stripped of GPS/polyglot data.
     *
     * @return array{
     *     original_filename: string,
     *     image_path: string,
     *     ela_image_path: string|null,
     *     full_path: string,
     *     exif_source_path: string,
     *     mime_type: string,
     *     file_size: int,
     *     image_width: int,
     *     image_height: int,
     *     file_hash: string,
     *     base64_data: string
     * }
     */
    public function store(UploadedFile $file): array
    {
        $realPath = $file->getRealPath();

        if ($realPath === false || ! is_readable($realPath)) {
            throw new RuntimeException('File gambar sementara tidak dapat dibaca oleh server.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $finfoMime = (string) $finfo->file($realPath);
        $dimensions = @getimagesize($realPath);

        if (! is_array($dimensions) || ! isset($dimensions[0], $dimensions[1], $dimensions['mime'])) {
            throw new RuntimeException('Struktur piksel gambar tidak valid atau rusak.');
        }

        $detectedMime = strtolower((string) $dimensions['mime']);

        if (
            ! isset(self::ALLOWED_MIME_EXTENSIONS[$detectedMime])
            || ! isset(self::ALLOWED_MIME_EXTENSIONS[$finfoMime])
            || $detectedMime !== $finfoMime
        ) {
            throw new RuntimeException('Tipe biner gambar tidak diizinkan oleh kebijakan keamanan.');
        }

        $width = (int) $dimensions[0];
        $height = (int) $dimensions[1];

        if ($width < 1 || $height < 1 || ($width * $height) > self::MAX_TOTAL_PIXELS) {
            throw new RuntimeException('Total piksel gambar melebihi batas aman pemrosesan memori.');
        }

        $rawBytes = file_get_contents($realPath);

        if ($rawBytes === false || $rawBytes === '') {
            throw new RuntimeException('Gagal membaca byte asli dari file gambar yang diunggah.');
        }

        $sanitizedWebpBytes = $this->reencodeCompactWebp($rawBytes);
        $originalExtension = self::ALLOWED_MIME_EXTENSIONS[$detectedMime];
        $directory = 'scans/'.now()->format('Y/m');
        $uuid = Str::uuid()->toString();
        $storedPath = $directory.'/'.$uuid.'.webp';

        $written = Storage::disk('public')->put($storedPath, $sanitizedWebpBytes);

        if (! $written) {
            throw new RuntimeException('Gagal menyimpan file gambar ke penyimpanan lokal.');
        }

        $elaStoredPath = null;

        try {
            $elaResult = $this->elaGeneratorService->generate($rawBytes);
            $candidateElaPath = $directory.'/'.$uuid.'-ela.webp';
            if (Storage::disk('public')->put($candidateElaPath, $elaResult['ela_bytes'])) {
                $elaStoredPath = $candidateElaPath;
            }
        } catch (\Throwable) {
            $elaStoredPath = null;
        }

        return [
            'original_filename' => $this->sanitizeOriginalFilename($file->getClientOriginalName(), $originalExtension),
            'image_path' => $storedPath,
            'ela_image_path' => $elaStoredPath,
            'full_path' => Storage::disk('public')->path($storedPath),
            'exif_source_path' => $realPath,
            'mime_type' => $detectedMime,
            'file_size' => strlen($rawBytes),
            'image_width' => $width,
            'image_height' => $height,
            'file_hash' => hash('sha256', $rawBytes),
            'base64_data' => base64_encode($rawBytes),
        ];
    }

    /**
     * Duplicate stored WebP assets for an isolated cross-session SHA-256 cache hit.
     *
     * @return array{image_path: string, ela_image_path: string|null, original_filename: string}
     */
    public function duplicateAssetsForSession(ImageScan $sourceScan, ?string $clientOriginalName): array
    {
        $disk = Storage::disk('public');
        $directory = 'scans/'.now()->format('Y/m');
        $uuid = Str::uuid()->toString();
        $sourceExt = pathinfo($sourceScan->image_path, PATHINFO_EXTENSION) ?: 'webp';
        $newImagePath = $directory.'/'.$uuid.'.'.$sourceExt;

        if (! $disk->copy($sourceScan->image_path, $newImagePath)) {
            throw new RuntimeException('Gagal menyalin aset pratinjau dari cache.');
        }

        $newElaPath = null;
        if (is_string($sourceScan->ela_image_path) && $sourceScan->ela_image_path !== '' && $disk->exists($sourceScan->ela_image_path)) {
            $candidateEla = $directory.'/'.$uuid.'-ela.webp';
            if ($disk->copy($sourceScan->ela_image_path, $candidateEla)) {
                $newElaPath = $candidateEla;
            }
        }

        $fallbackExt = self::ALLOWED_MIME_EXTENSIONS[$sourceScan->mime_type] ?? 'jpg';

        return [
            'image_path' => $newImagePath,
            'ela_image_path' => $newElaPath,
            'original_filename' => $this->sanitizeOriginalFilename($clientOriginalName, $fallbackExt),
        ];
    }

    public function delete(?string $imagePath): void
    {
        if ($imagePath && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }
    }

    /**
     * Prune scans older than configured retention hours and enforce max stored scan cap.
     */
    public function pruneExpiredAndOverflowScans(?int $overrideRetentionHours = null): int
    {
        $retentionHours = $overrideRetentionHours ?? max(1, (int) config('services.forensic_storage.retention_hours', 72));
        $maxStoredScans = max(10, (int) config('services.forensic_storage.max_stored_scans', 200));
        $deletedCount = 0;

        $cutoff = now()->subHours($retentionHours);

        ImageScan::query()
            ->where('created_at', '<', $cutoff)
            ->orderBy('id')
            ->chunkById(50, function ($expiredScans) use (&$deletedCount): void {
                foreach ($expiredScans as $scan) {
                    $scan->deleteStoredFiles();
                    $scan->delete();
                    $deletedCount++;
                }
            });

        $remainingCount = ImageScan::query()->count();
        if ($remainingCount > $maxStoredScans) {
            $overflow = $remainingCount - $maxStoredScans;
            $oldestOverflow = ImageScan::query()
                ->oldest('id')
                ->limit($overflow)
                ->get();

            foreach ($oldestOverflow as $scan) {
                $scan->deleteStoredFiles();
                $scan->delete();
                $deletedCount++;
            }
        }

        return $deletedCount;
    }

    /**
     * Downscale oversized images proportionally and encode as clean WebP (strips GPS/EXIF & polyglots).
     */
    private function reencodeCompactWebp(string $rawBytes): string
    {
        $sourceGd = @imagecreatefromstring($rawBytes);

        if (! $sourceGd instanceof GdImage) {
            throw new RuntimeException('Gagal mendekode buffer piksel gambar.');
        }

        $srcWidth = imagesx($sourceGd);
        $srcHeight = imagesy($sourceGd);
        $maxDim = max(320, (int) config('services.forensic_storage.display_max_dimension', 1280));
        $longestSide = max($srcWidth, $srcHeight);

        if ($longestSide > $maxDim) {
            $ratio = $maxDim / $longestSide;
            $dstWidth = max(1, (int) round($srcWidth * $ratio));
            $dstHeight = max(1, (int) round($srcHeight * $ratio));

            $targetGd = imagecreatetruecolor($dstWidth, $dstHeight);
            if (! $targetGd instanceof GdImage) {
                unset($sourceGd);

                throw new RuntimeException('Gagal mengalokasikan kanvas kompresi pratinjau.');
            }

            imagealphablending($targetGd, false);
            imagesavealpha($targetGd, true);
            $transparent = imagecolorallocatealpha($targetGd, 0, 0, 0, 127);
            imagefill($targetGd, 0, 0, (int) $transparent);
            imagecopyresampled($targetGd, $sourceGd, 0, 0, 0, 0, $dstWidth, $dstHeight, $srcWidth, $srcHeight);
            unset($sourceGd);
            $workingGd = $targetGd;
        } else {
            imagepalettetotruecolor($sourceGd);
            imagealphablending($sourceGd, false);
            imagesavealpha($sourceGd, true);
            $workingGd = $sourceGd;
        }

        ob_start();

        try {
            $encoded = imagewebp($workingGd, null, 84);
            $cleanBytes = (string) ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();
            unset($workingGd);

            throw new RuntimeException('Gagal menyusun ulang citra WebP aman.', 0, $exception);
        }

        unset($workingGd);

        if (! $encoded || $cleanBytes === '') {
            throw new RuntimeException('Hasil re-encode citra WebP kosong.');
        }

        return $cleanBytes;
    }

    public function sanitizeOriginalFilename(?string $clientName, string $fallbackExtension): string
    {
        $base = basename(str_replace('\\', '/', (string) $clientName));
        $cleaned = preg_replace('/[\x00-\x1F\x7F<>"\'`\\\\\/]+/u', '', $base) ?? '';
        $cleaned = trim((string) preg_replace('/\s+/u', ' ', $cleaned));

        if ($cleaned === '' || $cleaned === '.' || $cleaned === '..') {
            return 'spesimen.'.$fallbackExtension;
        }

        return mb_substr($cleaned, 0, 120);
    }
}
