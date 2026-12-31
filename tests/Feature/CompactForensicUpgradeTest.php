<?php

namespace Tests\Feature;

use App\Models\ImageScan;
use App\Services\ExifExtractorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompactForensicUpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('min:127.0.0.1');
        RateLimiter::clear('hr:127.0.0.1');

        config([
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-3.1-flash-lite',
            'services.gemini.fallback_models' => '',
            'services.gemini.max_attempts_per_model' => 1,
            'services.gemini.retry_delay_ms' => 0,
        ]);
    }

    public function test_inline_workbench_generates_ela_heatmap_and_deduplicates_identical_sha256_uploads(): void
    {
        Storage::fake('public');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'ai_probability_score' => 14,
                                        'edit_probability_score' => 79,
                                        'verdict' => 'LIKELY_EDITED',
                                        'rubric_breakdown' => [
                                            'lighting_and_shadows' => 'Arah bayangan sedikit berbeda pada objek tambahan.',
                                            'texture_and_noise' => 'Perbedaan residu kompresi lokal terdeteksi.',
                                            'anatomy_and_geometry' => 'Proporsi normal.',
                                            'edge_blending' => 'Terlihat batas masking halus.',
                                        ],
                                        'detected_anomalies' => ['Ketidakselarasan residu kompresi lokal.'],
                                        'confidence_note' => 'Indikasi kuat penyuntingan lokal.',
                                    ], JSON_THROW_ON_ERROR),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $gd = imagecreatetruecolor(120, 90);
        $bg = imagecolorallocate($gd, 40, 90, 140);
        $patch = imagecolorallocate($gd, 235, 70, 40);
        imagefill($gd, 0, 0, (int) $bg);
        imagefilledrectangle($gd, 30, 20, 80, 65, (int) $patch);
        ob_start();
        imagejpeg($gd, null, 92);
        $jpegBytes = (string) ob_get_clean();
        unset($gd);

        $firstUpload = UploadedFile::fake()->createWithContent('uji-ela.jpg', $jpegBytes);
        $firstResponse = $this->postJson('/scans', ['photo' => $firstUpload]);

        $firstResponse->assertCreated()
            ->assertJsonPath('data.verdict', 'LIKELY_EDITED')
            ->assertJsonStructure([
                'redirect_url',
                'data' => [
                    'public_id',
                    'report_code',
                    'report_url',
                    'image_url',
                    'ela_image_url',
                    'formatted_file_size',
                    'dimensions_label',
                    'verdict_short_label',
                    'verdict_summary',
                    'rubric_labels',
                ],
            ]);

        $scan = ImageScan::query()->firstOrFail();
        $this->assertNotNull($scan->ela_image_path);
        Storage::disk('public')->assertExists($scan->image_path);
        Storage::disk('public')->assertExists((string) $scan->ela_image_path);

        $showResponse = $this->get(route('scans.show', $scan));
        $showResponse->assertOk()
            ->assertSee('Loupe 3x')
            ->assertSee('data-specimen-layer="ela"', false)
            ->assertSee('Salin Tautan')
            ->assertSee('Cetak / PDF');

        $duplicateUpload = UploadedFile::fake()->createWithContent('salinan-sama.jpg', $jpegBytes);
        $cachedResponse = $this->postJson('/scans', ['photo' => $duplicateUpload]);

        $cachedResponse->assertOk()
            ->assertJsonPath('cached', true)
            ->assertJsonPath('data.public_id', $scan->public_id);

        $this->assertSame(1, ImageScan::query()->count());
        Http::assertSentCount(1);
    }

    public function test_exif_extractor_detects_c2pa_jumbf_and_iptc_trained_algorithmic_media_markers(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'fotolens_c2pa_');
        $this->assertNotFalse($tempFile);

        $binaryContent = "\x89PNG\r\n\x1a\n"
            .' caBX urn:c2pa:1234 c2pa.assertions '
            .' DigitalSourceType="http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia" '
            .' SynthID ';

        file_put_contents($tempFile, $binaryContent);

        try {
            $extractor = new ExifExtractorService;
            $result = $extractor->extract($tempFile, 'image/png');

            $this->assertTrue($result['c2pa_detected']);
            $this->assertTrue($result['software_suspicious']);
            $this->assertSame('IPTC: Trained Algorithmic Media (AI Generatif)', $result['ai_metadata_tag']);

            $promptSummary = $extractor->formatForPrompt($result, [
                'original_filename' => 'ai-render.png',
                'mime_type' => 'image/png',
                'image_width' => 1024,
                'image_height' => 1024,
            ]);

            $this->assertStringContainsString('Manifest C2PA / Content Credentials: TERDETEKSI', $promptSummary);
            $this->assertStringContainsString('Trained Algorithmic Media', $promptSummary);
        } finally {
            @unlink($tempFile);
        }
    }
}
