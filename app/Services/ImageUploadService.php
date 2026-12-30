<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageUploadService
{
    /**
     * Store uploaded image on the public disk and prepare binary/base64 metadata.
     *
     * @return array{
     *     original_filename: string,
     *     image_path: string,
     *     full_path: string,
     *     mime_type: string,
     *     file_size: int,
     *     image_width: int|null,
     *     image_height: int|null,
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

        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $directory = 'scans/'.now()->format('Y/m');
        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($directory, $filename, 'public');

        if ($storedPath === false) {
            throw new RuntimeException('Gagal menyimpan file gambar ke penyimpanan lokal.');
        }

        $fullStoredPath = Storage::disk('public')->path($storedPath);
        $dimensions = @getimagesize($fullStoredPath);
        $rawBytes = file_get_contents($fullStoredPath);

        if ($rawBytes === false) {
            $this->delete($storedPath);

            throw new RuntimeException('Gagal membaca kembali file gambar yang telah diunggah.');
        }

        $detectedMime = is_array($dimensions) && isset($dimensions['mime'])
            ? (string) $dimensions['mime']
            : ($file->getMimeType() ?: 'image/jpeg');

        return [
            'original_filename' => $file->getClientOriginalName() ?: $filename,
            'image_path' => $storedPath,
            'full_path' => $fullStoredPath,
            'mime_type' => $detectedMime,
            'file_size' => (int) filesize($fullStoredPath),
            'image_width' => is_array($dimensions) ? (int) $dimensions[0] : null,
            'image_height' => is_array($dimensions) ? (int) $dimensions[1] : null,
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
}
