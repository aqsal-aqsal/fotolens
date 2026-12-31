<?php

namespace App\Services;

class ExifExtractorService
{
    /**
     * Keywords indicating editing suites or generative AI tools in metadata.
     *
     * @var list<string>
     */
    private const SUSPICIOUS_SOFTWARE_KEYWORDS = [
        'photoshop',
        'lightroom',
        'gimp',
        'canva',
        'affinity',
        'picsart',
        'snapseed',
        'pixelmator',
        'capture one',
        'photopea',
        'midjourney',
        'stable diffusion',
        'comfyui',
        'automatic1111',
        'dall-e',
        'dalle',
        'firefly',
        'imagen',
        'synthid',
        'leonardo',
        'flux',
        'invokeai',
        'chatgpt',
        'sora',
    ];

    /**
     * Extract normalized EXIF, C2PA Content Credentials, and IPTC AI provenance safely.
     *
     * @return array{
     *     has_exif: bool,
     *     camera_make: string|null,
     *     camera_model: string|null,
     *     lens_model: string|null,
     *     software: string|null,
     *     software_suspicious: bool,
     *     captured_at: string|null,
     *     exposure_time: string|null,
     *     aperture: string|null,
     *     iso: string|null,
     *     focal_length: string|null,
     *     color_space: string|null,
     *     has_gps: bool,
     *     c2pa_detected: bool,
     *     ai_metadata_tag: string|null,
     *     embedded_ai_hint: string|null
     * }
     */
    public function extract(string $filePath, ?string $mimeType = null): array
    {
        $default = [
            'has_exif' => false,
            'camera_make' => null,
            'camera_model' => null,
            'lens_model' => null,
            'software' => null,
            'software_suspicious' => false,
            'captured_at' => null,
            'exposure_time' => null,
            'aperture' => null,
            'iso' => null,
            'focal_length' => null,
            'color_space' => null,
            'has_gps' => false,
            'c2pa_detected' => false,
            'ai_metadata_tag' => null,
            'embedded_ai_hint' => null,
        ];

        if (! is_file($filePath) || ! is_readable($filePath)) {
            return $default;
        }

        $provenance = $this->detectBinaryProvenanceAndSignatures($filePath);
        $embeddedHint = $provenance['embedded_hint'];
        $default['c2pa_detected'] = $provenance['c2pa_detected'];
        $default['ai_metadata_tag'] = $provenance['ai_metadata_tag'];

        $rawExif = $this->readExifSafely($filePath, $mimeType);

        if ($rawExif === null) {
            if ($embeddedHint !== null) {
                $default['software'] = $embeddedHint;
                $default['software_suspicious'] = true;
                $default['embedded_ai_hint'] = $embeddedHint;
            } elseif ($provenance['ai_metadata_tag'] !== null) {
                $default['software_suspicious'] = str_contains(strtolower($provenance['ai_metadata_tag']), 'algorithmic')
                    || str_contains(strtolower($provenance['ai_metadata_tag']), 'ai');
                $default['embedded_ai_hint'] = $provenance['ai_metadata_tag'];
            }

            return $default;
        }

        $ifd0 = is_array($rawExif['IFD0'] ?? null) ? $rawExif['IFD0'] : [];
        $exif = is_array($rawExif['EXIF'] ?? null) ? $rawExif['EXIF'] : [];
        $computed = is_array($rawExif['COMPUTED'] ?? null) ? $rawExif['COMPUTED'] : [];
        $gps = is_array($rawExif['GPS'] ?? null) ? $rawExif['GPS'] : [];

        $cameraMake = $this->cleanString($ifd0['Make'] ?? $rawExif['Make'] ?? null);
        $cameraModel = $this->cleanString($ifd0['Model'] ?? $rawExif['Model'] ?? null);
        $lensModel = $this->cleanString($exif['UndefinedTag:0xA434'] ?? $exif['LensModel'] ?? null);
        $software = $this->cleanString($ifd0['Software'] ?? $exif['Software'] ?? $rawExif['Software'] ?? $embeddedHint);
        $capturedAt = $this->normalizeDate(
            $this->cleanString($exif['DateTimeOriginal'] ?? $exif['DateTimeDigitized'] ?? $ifd0['DateTime'] ?? null),
        );

        $aperture = $this->cleanString($computed['ApertureFNumber'] ?? null)
            ?? $this->formatFNumber($exif['FNumber'] ?? null);

        $exposureTime = $this->formatExposureTime($exif['ExposureTime'] ?? null);
        $iso = $this->formatIso($exif['ISOSpeedRatings'] ?? null);
        $focalLength = $this->formatFocalLength($exif['FocalLength'] ?? null);
        $colorSpace = $this->formatColorSpace($exif['ColorSpace'] ?? null);
        $hasGps = isset($gps['GPSLatitude']) || isset($gps['GPSLongitude']);

        $hasMeaningfulExif = $cameraMake !== null
            || $cameraModel !== null
            || $software !== null
            || $capturedAt !== null
            || $aperture !== null
            || $exposureTime !== null
            || $iso !== null;

        $isAiProvenance = $provenance['ai_metadata_tag'] !== null
            && (
                str_contains(strtolower($provenance['ai_metadata_tag']), 'algorithmic')
                || str_contains(strtolower($provenance['ai_metadata_tag']), 'ai')
                || str_contains(strtolower($provenance['ai_metadata_tag']), 'synthid')
            );

        return [
            'has_exif' => $hasMeaningfulExif,
            'camera_make' => $cameraMake,
            'camera_model' => $cameraModel,
            'lens_model' => $lensModel,
            'software' => $software,
            'software_suspicious' => $this->isSuspiciousSoftware($software) || $embeddedHint !== null || $isAiProvenance,
            'captured_at' => $capturedAt,
            'exposure_time' => $exposureTime,
            'aperture' => $aperture,
            'iso' => $iso,
            'focal_length' => $focalLength,
            'color_space' => $colorSpace,
            'has_gps' => $hasGps,
            'c2pa_detected' => $provenance['c2pa_detected'],
            'ai_metadata_tag' => $provenance['ai_metadata_tag'],
            'embedded_ai_hint' => $embeddedHint ?? $provenance['ai_metadata_tag'],
        ];
    }

    /**
     * Format EXIF & C2PA metadata as a sanitized summary for the Gemini prompt.
     *
     * @param  array<string, mixed>  $exifData
     * @param  array{original_filename?: string, mime_type?: string, image_width?: int|null, image_height?: int|null, file_size?: int}  $fileMeta
     */
    public function formatForPrompt(array $exifData, array $fileMeta = []): string
    {
        $lines = [];

        $safeFilename = $this->cleanString($fileMeta['original_filename'] ?? null);
        if ($safeFilename !== null) {
            $lines[] = '- Nama File: '.$safeFilename;
        }

        if (! empty($fileMeta['mime_type'])) {
            $lines[] = '- Tipe MIME: '.$fileMeta['mime_type'];
        }

        if (! empty($fileMeta['image_width']) && ! empty($fileMeta['image_height'])) {
            $lines[] = sprintf('- Dimensi: %dx%d piksel', $fileMeta['image_width'], $fileMeta['image_height']);
        }

        if (! empty($exifData['c2pa_detected'])) {
            $lines[] = '- Manifest C2PA / Content Credentials: TERDETEKSI di dalam struktur biner file.';
        }

        if (! empty($exifData['ai_metadata_tag'])) {
            $lines[] = '- Penanda Provenans IPTC / C2PA: '.$exifData['ai_metadata_tag'];
        }

        if (
            empty($exifData['has_exif'])
            && empty($exifData['embedded_ai_hint'])
            && empty($exifData['c2pa_detected'])
            && empty($exifData['ai_metadata_tag'])
        ) {
            $lines[] = '- Status EXIF: Tidak ditemukan metadata EXIF kamera (umum terjadi pada gambar hasil unduhan media sosial, tangkapan layar, ekspor web, atau hasil generator AI).';

            return implode("\n", $lines);
        }

        $camera = trim(implode(' ', array_filter([
            $exifData['camera_make'] ?? null,
            $exifData['camera_model'] ?? null,
        ])));

        $lines[] = '- Kamera: '.($camera !== '' ? $camera : 'Tidak tercatat');
        $lines[] = '- Lensa: '.($exifData['lens_model'] ?? 'Tidak tercatat');
        $lines[] = '- Software / Pemroses: '.($exifData['software'] ?? 'Tidak tercatat');
        $lines[] = '- Waktu Pengambilan: '.($exifData['captured_at'] ?? 'Tidak tercatat');

        $exposureParts = array_filter([
            $exifData['aperture'] ?? null,
            $exifData['exposure_time'] ?? null,
            isset($exifData['iso']) ? 'ISO '.$exifData['iso'] : null,
            $exifData['focal_length'] ?? null,
        ]);

        if ($exposureParts !== []) {
            $lines[] = '- Parameter Eksposur: '.implode(' | ', $exposureParts);
        }

        if (! empty($exifData['embedded_ai_hint'])) {
            $lines[] = '- Jejak Header / Chunk: '.$exifData['embedded_ai_hint'];
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readExifSafely(string $filePath, ?string $mimeType): ?array
    {
        if (! function_exists('exif_read_data')) {
            return null;
        }

        if ($mimeType !== null && ! in_array($mimeType, ['image/jpeg', 'image/jpg', 'image/tiff', 'image/webp'], true)) {
            return null;
        }

        set_error_handler(static fn (): bool => true);

        try {
            $data = exif_read_data($filePath, 'ANY_TAG', true);
        } catch (\Throwable) {
            $data = false;
        } finally {
            restore_error_handler();
        }

        return is_array($data) ? $data : null;
    }

    /**
     * Scan header (128 KB) and tail (64 KB) binary windows for C2PA JUMBF boxes,
     * IPTC DigitalSourceType URIs, XMP markers, and PNG/WebP AI generator chunks.
     *
     * @return array{c2pa_detected: bool, ai_metadata_tag: string|null, embedded_hint: string|null}
     */
    private function detectBinaryProvenanceAndSignatures(string $filePath): array
    {
        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            return [
                'c2pa_detected' => false,
                'ai_metadata_tag' => null,
                'embedded_hint' => null,
            ];
        }

        $fileSize = (int) @filesize($filePath);
        $headChunk = (string) fread($handle, 131072);
        $tailChunk = '';

        if ($fileSize > 131072) {
            $seekOffset = max(131072, $fileSize - 65536);
            if (@fseek($handle, $seekOffset) === 0) {
                $tailChunk = (string) fread($handle, 65536);
            }
        }

        fclose($handle);

        $window = $headChunk."\n".$tailChunk;

        $c2paDetected = preg_match('/(c2pa\.(assertions|claim|signature|ingredient)|urn:c2pa:|jumb.{0,32}c2pa|caBX)/is', $window) === 1;

        $iptcPatterns = [
            'IPTC: Composite AI Generatif (Generative Fill / Inpainting)' => '/compositeWithTrainedAlgorithmicMedia/i',
            'IPTC: Trained Algorithmic Media (AI Generatif)' => '/trainedAlgorithmicMedia/i',
            'IPTC: Algorithmic Media' => '/digitalsourcetype\/algorithmicMedia/i',
            'IPTC: Digital Capture (Tangkapan Kamera)' => '/digitalsourcetype\/digitalCapture/i',
            'Google SynthID / Imagen Provenance' => '/(SynthID|Google\s+Imagen|Made\s+with\s+Google\s+AI)/i',
            'C2PA OpenAI / ChatGPT Image' => '/(ChatGPT|GPT-4o|DALL[·-]E)\s*(Image|C2PA)?/i',
        ];

        $aiMetadataTag = null;
        foreach ($iptcPatterns as $tagLabel => $pattern) {
            if (preg_match($pattern, $window) === 1) {
                $aiMetadataTag = $tagLabel;
                break;
            }
        }

        if ($aiMetadataTag === null && $c2paDetected) {
            $aiMetadataTag = 'Manifest C2PA Content Credentials Terdeteksi';
        }

        $softwareSignatures = [
            'Adobe Photoshop' => '/Adobe Photoshop\s*[0-9A-Za-z.\s()]*/i',
            'Adobe Lightroom' => '/Adobe Photoshop Lightroom\s*[0-9A-Za-z.\s()]*/i',
            'Adobe Firefly' => '/Adobe Firefly[0-9A-Za-z.\s]*/i',
            'ComfyUI Workflow' => '/ComfyUI/i',
            'Stable Diffusion Parameters' => '/Steps:\s*\d+,\s*Sampler:/i',
            'Black Forest Labs Flux' => '/(FLUX\.1|Black Forest Labs)/i',
            'Midjourney' => '/Midjourney/i',
            'DALL-E / C2PA OpenAI' => '/(DALL[·-]E|OpenAI)/i',
            'InvokeAI' => '/InvokeAI/i',
            'GIMP' => '/GIMP\s*[0-9.]*/i',
            'Canva' => '/Canva/i',
        ];

        $embeddedHint = null;
        foreach ($softwareSignatures as $label => $pattern) {
            if (preg_match($pattern, $window, $matches) === 1) {
                $embeddedHint = $this->cleanString($matches[0]) ?? $label;
                break;
            }
        }

        return [
            'c2pa_detected' => $c2paDetected,
            'ai_metadata_tag' => $aiMetadataTag,
            'embedded_hint' => $embeddedHint,
        ];
    }

    private function isSuspiciousSoftware(?string $software): bool
    {
        if ($software === null || $software === '') {
            return false;
        }

        $lower = strtolower($software);

        foreach (self::SUSPICIOUS_SOFTWARE_KEYWORDS as $keyword) {
            if (str_contains($lower, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function cleanString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $string = trim((string) $value);
        $string = preg_replace('/[\x00-\x1F\x7F<>`]+/u', ' ', $string) ?? $string;

        if (! mb_check_encoding($string, 'UTF-8')) {
            $string = mb_convert_encoding($string, 'UTF-8', 'ISO-8859-1');
        }

        $string = trim($string);

        return $string !== '' ? mb_substr($string, 0, 180) : null;
    }

    private function normalizeDate(?string $rawDate): ?string
    {
        if ($rawDate === null) {
            return null;
        }

        if (preg_match('/^(\d{4}):(\d{2}):(\d{2})\s+(\d{2}:\d{2}:\d{2})$/', $rawDate, $matches) === 1) {
            return sprintf('%s-%s-%s %s', $matches[1], $matches[2], $matches[3], $matches[4]);
        }

        return $rawDate;
    }

    private function formatFNumber(mixed $raw): ?string
    {
        $ratio = $this->evaluateRational($raw);

        if ($ratio === null || $ratio <= 0) {
            return null;
        }

        return 'f/'.rtrim(rtrim(number_format($ratio, 1, '.', ''), '0'), '.');
    }

    private function formatExposureTime(mixed $raw): ?string
    {
        if (is_string($raw) && preg_match('/^\d+\/\d+$/', trim($raw)) === 1) {
            [$num, $den] = array_map('intval', explode('/', trim($raw)));
            if ($num > 0 && $den > 0) {
                if ($num >= $den) {
                    return rtrim(rtrim(number_format($num / $den, 2, '.', ''), '0'), '.').' s';
                }

                return '1/'.(int) round($den / $num).' s';
            }
        }

        $seconds = $this->evaluateRational($raw);
        if ($seconds === null || $seconds <= 0) {
            return null;
        }

        if ($seconds >= 1) {
            return rtrim(rtrim(number_format($seconds, 2, '.', ''), '0'), '.').' s';
        }

        return '1/'.max(1, (int) round(1 / $seconds)).' s';
    }

    private function formatIso(mixed $raw): ?string
    {
        if (is_array($raw)) {
            $raw = reset($raw);
        }

        return $this->cleanString($raw);
    }

    private function formatFocalLength(mixed $raw): ?string
    {
        $mm = $this->evaluateRational($raw);

        if ($mm === null || $mm <= 0) {
            return null;
        }

        return rtrim(rtrim(number_format($mm, 1, '.', ''), '0'), '.').' mm';
    }

    private function formatColorSpace(mixed $raw): ?string
    {
        if ($raw === 1 || $raw === '1') {
            return 'sRGB';
        }

        if ($raw === 2 || $raw === '2') {
            return 'Adobe RGB';
        }

        if ($raw === 65535 || $raw === '65535') {
            return 'Uncalibrated';
        }

        return null;
    }

    private function evaluateRational(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if (str_contains($trimmed, '/')) {
                [$numerator, $denominator] = explode('/', $trimmed, 2);
                if (is_numeric($numerator) && is_numeric($denominator) && (float) $denominator != 0.0) {
                    return (float) $numerator / (float) $denominator;
                }
            } elseif (is_numeric($trimmed)) {
                return (float) $trimmed;
            }
        }

        return null;
    }
}
