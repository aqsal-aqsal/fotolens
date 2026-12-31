<?php

namespace App\Services;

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
     * Allowed binary MIME types mapped strictly to safe storage extensions.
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
     * generate an ELA heatmap, and store a GD-reencoded copy stripped of GPS/polyglot data.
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

        $sanitizedBytes = $this->reencodeCleanImage($rawBytes, $detectedMime);
        $extension = self::ALLOWED_MIME_EXTENSIONS[$detectedMime];
        $directory = 'scans/'.now()->format('Y/m');
        $uuid = Str::uuid()->toString();
        $filename = $uuid.'.'.$extension;
        $storedPath = $directory.'/'.$filename;

        $written = Storage::disk('public')->put($storedPath, $sanitizedBytes);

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
            'original_filename' => $this->sanitizeOriginalFilename($file->getClientOriginalName(), $extension),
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

    public function delete(?string $imagePath): void
    {
        if ($imagePath && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }
    }

    /**
     * Re-encode pixel buffer via GD to strip private GPS/EXIF tags and neutralize polyglot payloads.
     */
    private function reencodeCleanImage(string $rawBytes, string $mimeType): string
    {
        $gdImage = @imagecreatefromstring($rawBytes);

        if (! $gdImage instanceof GdImage) {
            throw new RuntimeException('Gagal mendekode buffer piksel gambar.');
        }

        ob_start();

        try {
            if ($mimeType === 'image/png') {
                imagealphablending($gdImage, false);
                imagesavealpha($gdImage, true);
                $encoded = imagepng($gdImage, null, 6);
            } elseif ($mimeType === 'image/webp') {
                imagealphablending($gdImage, false);
                imagesavealpha($gdImage, true);
                $encoded = imagewebp($gdImage, null, 88);
            } else {
                $encoded = imagejpeg($gdImage, null, 90);
            }

            $cleanBytes = (string) ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();
            unset($gdImage);

            throw new RuntimeException('Gagal menyusun ulang citra aman.', 0, $exception);
        }

        unset($gdImage);

        if (! $encoded || $cleanBytes === '') {
            throw new RuntimeException('Hasil re-encode citra kosong.');
        }

        return $cleanBytes;
    }

    private function sanitizeOriginalFilename(?string $clientName, string $fallbackExtension): string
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
