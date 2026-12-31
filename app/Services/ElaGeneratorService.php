<?php

namespace App\Services;

use GdImage;
use RuntimeException;

class ElaGeneratorService
{
    private const MAX_WORKING_DIMENSION = 512;

    private const JPEG_REFERENCE_QUALITY = 90;

    private const AMPLIFICATION_SCALE = 18;

    /**
     * Generate an Error Level Analysis (ELA) WebP heatmap buffer from raw image bytes.
     *
     * @return array{ela_bytes: string, mean_delta: float}
     */
    public function generate(string $rawBytes): array
    {
        $originalGd = @imagecreatefromstring($rawBytes);

        if (! $originalGd instanceof GdImage) {
            throw new RuntimeException('Gagal mendekode citra untuk analisis ELA.');
        }

        $srcWidth = imagesx($originalGd);
        $srcHeight = imagesy($originalGd);

        [$workWidth, $workHeight] = $this->calculateWorkingDimensions($srcWidth, $srcHeight);

        $referenceGd = imagecreatetruecolor($workWidth, $workHeight);
        if (! $referenceGd instanceof GdImage) {
            unset($originalGd);

            throw new RuntimeException('Gagal mengalokasikan buffer referensi ELA.');
        }

        $blackBg = imagecolorallocate($referenceGd, 0, 0, 0);
        imagefill($referenceGd, 0, 0, (int) $blackBg);
        imagecopyresampled($referenceGd, $originalGd, 0, 0, 0, 0, $workWidth, $workHeight, $srcWidth, $srcHeight);
        unset($originalGd);

        ob_start();
        $jpegOk = imagejpeg($referenceGd, null, self::JPEG_REFERENCE_QUALITY);
        $recompressedJpeg = (string) ob_get_clean();

        if (! $jpegOk || $recompressedJpeg === '') {
            unset($referenceGd);

            throw new RuntimeException('Gagal membuat ulang kompresi referensi JPEG 90% untuk ELA.');
        }

        $recompressedGd = @imagecreatefromstring($recompressedJpeg);
        if (! $recompressedGd instanceof GdImage) {
            unset($referenceGd);

            throw new RuntimeException('Gagal membaca kembali buffer referensi JPEG ELA.');
        }

        $elaGd = imagecreatetruecolor($workWidth, $workHeight);
        if (! $elaGd instanceof GdImage) {
            unset($referenceGd, $recompressedGd);

            throw new RuntimeException('Gagal mengalokasikan kanvas heatmap ELA.');
        }

        $totalDelta = 0.0;
        $pixelCount = max(1, $workWidth * $workHeight);

        for ($y = 0; $y < $workHeight; $y++) {
            for ($x = 0; $x < $workWidth; $x++) {
                $rgbA = (int) imagecolorat($referenceGd, $x, $y);
                $rgbB = (int) imagecolorat($recompressedGd, $x, $y);

                $dr = abs((($rgbA >> 16) & 0xFF) - (($rgbB >> 16) & 0xFF));
                $dg = abs((($rgbA >> 8) & 0xFF) - (($rgbB >> 8) & 0xFF));
                $db = abs(($rgbA & 0xFF) - ($rgbB & 0xFF));

                $totalDelta += ($dr + $dg + $db) / 3.0;

                $er = min(255, $dr * self::AMPLIFICATION_SCALE);
                $eg = min(255, $dg * self::AMPLIFICATION_SCALE);
                $eb = min(255, $db * self::AMPLIFICATION_SCALE);

                $color = ($er << 16) | ($eg << 8) | $eb;
                imagesetpixel($elaGd, $x, $y, $color);
            }
        }

        unset($referenceGd, $recompressedGd);

        ob_start();
        $webpOk = imagewebp($elaGd, null, 85);
        $elaBytes = (string) ob_get_clean();
        unset($elaGd);

        if (! $webpOk || $elaBytes === '') {
            throw new RuntimeException('Gagal mengenkode output WebP heatmap ELA.');
        }

        return [
            'ela_bytes' => $elaBytes,
            'mean_delta' => round($totalDelta / $pixelCount, 2),
        ];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function calculateWorkingDimensions(int $width, int $height): array
    {
        $maxSide = max($width, $height);

        if ($maxSide <= self::MAX_WORKING_DIMENSION) {
            return [max(1, $width), max(1, $height)];
        }

        $ratio = self::MAX_WORKING_DIMENSION / $maxSide;

        return [
            max(1, (int) round($width * $ratio)),
            max(1, (int) round($height * $ratio)),
        ];
    }
}
