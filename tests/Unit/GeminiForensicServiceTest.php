<?php

namespace Tests\Unit;

use App\Exceptions\GeminiForensicException;
use App\Services\ExifExtractorService;
use App\Services\GeminiForensicService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiForensicServiceTest extends TestCase
{
    public function test_missing_api_key_throws_clear_forensic_exception(): void
    {
        config(['services.gemini.api_key' => '']);

        $service = new GeminiForensicService;

        $this->expectException(GeminiForensicException::class);
        $this->expectExceptionMessage('GEMINI_API_KEY');

        $service->analyze(base64_encode('img'), 'image/jpeg', '- Status EXIF: Kosong');
    }

    public function test_connection_timeout_throws_timeout_forensic_exception(): void
    {
        config([
            'services.gemini.api_key' => 'valid-key',
            'services.gemini.model' => 'gemini-4-neon',
        ]);

        Http::fake(function (): never {
            throw new ConnectionException('Connection timed out');
        });

        $service = new GeminiForensicService;

        try {
            $service->analyze(base64_encode('img'), 'image/jpeg', '- Status EXIF: Kosong');
            $this->fail('Expected GeminiForensicException was not thrown.');
        } catch (GeminiForensicException $exception) {
            $this->assertSame('timeout', $exception->errorCategory);
            $this->assertSame(504, $exception->getCode());
        }
    }

    public function test_invalid_json_schema_from_gemini_throws_invalid_response_exception(): void
    {
        config([
            'services.gemini.api_key' => 'valid-key',
            'services.gemini.model' => 'gemini-4-neon',
        ]);

        Http::fake([
            '*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => '{"ai_probability_score": 50}'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = new GeminiForensicService;

        try {
            $service->analyze(base64_encode('img'), 'image/jpeg', '- Status EXIF: Kosong');
            $this->fail('Expected GeminiForensicException was not thrown.');
        } catch (GeminiForensicException $exception) {
            $this->assertSame('invalid_response', $exception->errorCategory);
        }
    }

    public function test_exif_extractor_handles_png_and_detects_embedded_software_signature(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'fotolens_test_');
        $this->assertNotFalse($tempFile);

        file_put_contents($tempFile, "\x89PNG\r\n\x1a\n Software: Adobe Photoshop 2026 ComfyUI");

        try {
            $extractor = new ExifExtractorService;
            $result = $extractor->extract($tempFile, 'image/png');

            $this->assertFalse($result['has_exif']);
            $this->assertTrue($result['software_suspicious']);
            $this->assertNotNull($result['software']);
            $this->assertStringContainsString('Adobe Photoshop', (string) $result['software']);

            $promptSummary = $extractor->formatForPrompt($result, [
                'original_filename' => 'sample.png',
                'mime_type' => 'image/png',
                'image_width' => 1024,
                'image_height' => 1024,
            ]);

            $this->assertStringContainsString('sample.png', $promptSummary);
            $this->assertStringContainsString('1024x1024', $promptSummary);
            $this->assertStringContainsString('Adobe Photoshop', $promptSummary);
        } finally {
            @unlink($tempFile);
        }
    }

    public function test_retries_same_model_on_transient_503_and_recovers(): void
    {
        config([
            'services.gemini.api_key' => 'valid-key',
            'services.gemini.model' => 'gemini-flash-lite-latest',
            'services.gemini.fallback_models' => '',
            'services.gemini.max_attempts_per_model' => 2,
            'services.gemini.retry_delay_ms' => 0,
        ]);

        $validPayload = [
            'ai_probability_score' => 12,
            'edit_probability_score' => 8,
            'verdict' => 'LIKELY_AUTHENTIC',
            'rubric_breakdown' => [
                'lighting_and_shadows' => 'Pencahayaan alami konsisten.',
                'texture_and_noise' => 'Noise sensor merata.',
                'anatomy_and_geometry' => 'Proporsi geometris akurat.',
                'edge_blending' => 'Transisi tepi optis wajar.',
            ],
            'detected_anomalies' => [],
            'confidence_note' => 'Keyakinan tinggi dari konsistensi optik.',
        ];

        Http::fake([
            '*/models/gemini-flash-lite-latest:generateContent' => Http::sequence()
                ->push([
                    'error' => [
                        'code' => 503,
                        'message' => 'This model is currently experiencing high demand.',
                        'status' => 'UNAVAILABLE',
                    ],
                ], 503)
                ->push([
                    'candidates' => [
                        [
                            'content' => [
                                'parts' => [
                                    ['text' => json_encode($validPayload, JSON_THROW_ON_ERROR)],
                                ],
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $service = new GeminiForensicService;
        $result = $service->analyze(base64_encode('img'), 'image/jpeg', '- Status EXIF: Tersedia');

        $this->assertSame('LIKELY_AUTHENTIC', $result['verdict']);
        $this->assertSame('gemini-flash-lite-latest', $result['model_used']);
        Http::assertSentCount(2);
    }

    public function test_falls_back_to_secondary_model_when_primary_model_remains_unavailable(): void
    {
        config([
            'services.gemini.api_key' => 'valid-key',
            'services.gemini.model' => 'gemini-flash-lite-latest',
            'services.gemini.fallback_models' => 'gemini-3.1-flash-lite,gemini-3.5-flash-lite',
            'services.gemini.max_attempts_per_model' => 2,
            'services.gemini.retry_delay_ms' => 0,
        ]);

        $validPayload = [
            'ai_probability_score' => 84,
            'edit_probability_score' => 15,
            'verdict' => 'LIKELY_AI_GENERATED',
            'rubric_breakdown' => [
                'lighting_and_shadows' => 'Arah bayangan tidak sinkron.',
                'texture_and_noise' => 'Tekstur halus khas model difusi.',
                'anatomy_and_geometry' => 'Distorsi halus pada jari.',
                'edge_blending' => 'Batas rambut menyatu tidak wajar.',
            ],
            'detected_anomalies' => ['Artefak tekstur sintetis.'],
            'confidence_note' => 'Terverifikasi melalui model cadangan.',
        ];

        Http::fake([
            '*/models/gemini-flash-lite-latest:generateContent' => Http::response([
                'error' => [
                    'code' => 503,
                    'message' => 'This model is currently experiencing high demand.',
                    'status' => 'UNAVAILABLE',
                ],
            ], 503),
            '*/models/gemini-3.1-flash-lite:generateContent' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => json_encode($validPayload, JSON_THROW_ON_ERROR)],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $service = new GeminiForensicService;
        $result = $service->analyze(base64_encode('img'), 'image/jpeg', '- Status EXIF: Kosong');

        $this->assertSame('LIKELY_AI_GENERATED', $result['verdict']);
        $this->assertSame('gemini-3.1-flash-lite', $result['model_used']);
        Http::assertSentCount(3);
    }
}
