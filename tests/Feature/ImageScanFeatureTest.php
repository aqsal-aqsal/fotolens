<?php

namespace Tests\Feature;

use App\Enums\ScanVerdict;
use App\Models\ImageScan;
use App\Services\VaultSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageScanFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-4-neon',
            'services.gemini.base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'services.gemini.timeout' => 30,
        ]);
    }

    public function test_upload_page_loads_successfully(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('FotoLens');
        $response->assertSee('Analisis Foto');
        $response->assertSee('gemini-4-neon');
    }

    public function test_upload_validates_missing_file_invalid_format_and_size_limit(): void
    {
        $this->post('/scans', [])
            ->assertSessionHasErrors(['photo']);

        $invalidPdf = UploadedFile::fake()->create('dokumen.pdf', 120, 'application/pdf');
        $this->post('/scans', ['photo' => $invalidPdf])
            ->assertSessionHasErrors(['photo']);

        $oversizedImage = UploadedFile::fake()->image('terlalu-besar.jpg')->size(10500);
        $this->post('/scans', ['photo' => $oversizedImage])
            ->assertSessionHasErrors(['photo']);
    }

    public function test_successful_photo_upload_analyzes_with_gemini_and_persists_scan(): void
    {
        Storage::fake('public');

        $geminiPayload = [
            'ai_probability_score' => 91,
            'edit_probability_score' => 19,
            'verdict' => 'LIKELY_AI_GENERATED',
            'rubric_breakdown' => [
                'lighting_and_shadows' => 'Pantulan spekular pada mata tidak selaras arah cahaya utama.',
                'texture_and_noise' => 'Tekstur permukaan kulit terlalu halus khas generator difusi.',
                'anatomy_and_geometry' => 'Terdapat asimetri pada struktur jari tangan kanan.',
                'edge_blending' => 'Batas rambut terhadap latar kabur secara tidak optis.',
            ],
            'detected_anomalies' => [
                'Tekstur mikro kulit tanpa pori alami.',
                'Distorsi anatomi halus pada ruas jari.',
            ],
            'confidence_note' => 'Tingkat keyakinan tinggi berdasarkan kombinasi artefak tekstur dan geometri.',
        ];

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => json_encode($geminiPayload, JSON_THROW_ON_ERROR)],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $photo = UploadedFile::fake()->image('potret-uji.jpg', 800, 600);

        $response = $this->post('/scans', [
            'photo' => $photo,
        ]);

        $scan = ImageScan::query()->first();
        $this->assertNotNull($scan);
        $response->assertRedirect(route('scans.show', $scan));

        Storage::disk('public')->assertExists($scan->image_path);
        $this->assertSame('potret-uji.jpg', $scan->original_filename);
        $this->assertSame(91, $scan->ai_probability_score);
        $this->assertSame(19, $scan->edit_probability_score);
        $this->assertSame(ScanVerdict::LikelyAiGenerated, $scan->verdict);
        $this->assertCount(2, $scan->detected_anomalies);
        $this->assertSame('gemini-4-neon', $scan->model_used);

        Http::assertSent(function (HttpClientRequest $request): bool {
            $body = $request->data();

            return str_contains($request->url(), '/models/gemini-4-neon:generateContent')
                && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
                && ($body['generationConfig']['temperature'] ?? null) === 0.1
                && ($body['generationConfig']['responseMimeType'] ?? null) === 'application/json'
                && isset($body['system_instruction']['parts'][0]['text'])
                && isset($body['contents'][0]['parts'][1]['inline_data']['data']);
        });
    }

    public function test_json_scan_endpoint_returns_structured_json_response(): void
    {
        Storage::fake('public');

        $geminiPayload = [
            'ai_probability_score' => 10,
            'edit_probability_score' => 78,
            'verdict' => 'LIKELY_EDITED',
            'rubric_breakdown' => [
                'lighting_and_shadows' => 'Pencahayaan subjek depan lebih terang dibanding latar.',
                'texture_and_noise' => 'Perbedaan kompresi lokal pada area wajah.',
                'anatomy_and_geometry' => 'Proporsi objek normal.',
                'edge_blending' => 'Terlihat halo tipis di sekeliling bahu.',
            ],
            'detected_anomalies' => [
                'Halo masking pada batas bahu kiri.',
            ],
            'confidence_note' => 'Indikasi kuat penyuntingan selektif.',
        ];

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => json_encode($geminiPayload, JSON_THROW_ON_ERROR)],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $webpPhoto = UploadedFile::fake()->image('komposit.webp', 640, 480);

        $response = $this->postJson('/scans', [
            'photo' => $webpPhoto,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.verdict', 'LIKELY_EDITED')
            ->assertJsonPath('data.ai_probability_score', 10)
            ->assertJsonPath('data.edit_probability_score', 78)
            ->assertJsonStructure([
                'message',
                'redirect_url',
                'data' => [
                    'id',
                    'ai_probability_score',
                    'edit_probability_score',
                    'verdict',
                    'rubric_breakdown' => [
                        'lighting_and_shadows',
                        'texture_and_noise',
                        'anatomy_and_geometry',
                        'edge_blending',
                    ],
                    'detected_anomalies',
                    'confidence_note',
                ],
            ]);
    }

    public function test_result_page_displays_verdict_disclaimer_rubrics_and_exif(): void
    {
        $scan = ImageScan::factory()->edited()->create([
            'original_filename' => 'editorial-retouch.jpg',
        ]);

        $response = $this->get(route('scans.show', $scan));

        $response->assertOk();
        $response->assertSee('editorial-retouch.jpg');
        $response->assertSee('Terindikasi Editan Manual');
        $response->assertSee('Disclaimer Forensik');
        $response->assertSee('Pencahayaan &amp; Bayangan', false);
        $response->assertSee('Tekstur &amp; Pola Noise', false);
        $response->assertSee('Anatomi &amp; Geometri', false);
        $response->assertSee('Penyambungan Tepi (Edge Blending)');
        $response->assertSee('Adobe Photoshop 26.2 (Windows)');
    }

    public function test_history_page_lists_scans_and_filters_by_verdict(): void
    {
        $vaultToken = str_repeat('a', 64);
        $ownerHash = VaultSessionService::hashToken($vaultToken);

        ImageScan::factory()->authentic()->create([
            'owner_token_hash' => $ownerHash,
            'original_filename' => 'kamera-asli.jpg',
        ]);
        ImageScan::factory()->aiGenerated()->create([
            'owner_token_hash' => $ownerHash,
            'original_filename' => 'sintetis-ai.png',
        ]);

        $allResponse = $this->withCookie(VaultSessionService::COOKIE_NAME, $vaultToken)->get('/history');
        $allResponse->assertOk();
        $allResponse->assertSee('kamera-asli.jpg');
        $allResponse->assertSee('sintetis-ai.png');

        $filteredResponse = $this->withCookie(VaultSessionService::COOKIE_NAME, $vaultToken)
            ->get('/history?verdict=LIKELY_AI_GENERATED');
        $filteredResponse->assertOk();
        $filteredResponse->assertSee('sintetis-ai.png');
        $filteredResponse->assertDontSee('kamera-asli.jpg');
    }

    public function test_failed_gemini_call_cleans_up_uploaded_file_and_displays_graceful_error(): void
    {
        Storage::fake('public');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => [
                    'code' => 429,
                    'message' => 'Quota exceeded for metric.',
                    'status' => 'RESOURCE_EXHAUSTED',
                ],
            ], 429),
        ]);

        $photo = UploadedFile::fake()->image('uji-kuota.png', 500, 500);

        $response = $this->from('/')->post('/scans', [
            'photo' => $photo,
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHas('analysis_error');
        $this->assertSame(0, ImageScan::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles('scans'));
    }
}
