<?php

namespace Tests\Feature;

use App\Models\ImageScan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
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

    public function test_responses_enforce_strict_security_headers_csp_nonce_and_zero_external_cdns(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $response->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("style-src 'self'", $csp);
        $this->assertStringNotContainsString("'unsafe-inline'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);

        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9+\\/=_-]+)'/", $csp, 'CSP must include cryptographic script nonce.');
        preg_match("/'nonce-([A-Za-z0-9+\\/=_-]+)'/", $csp, $matches);
        $nonce = $matches[1] ?? '';

        $html = $response->getContent();
        $this->assertNotFalse($html);
        $this->assertStringContainsString('nonce="'.$nonce.'"', $html);
        $this->assertStringNotContainsString('unpkg.com', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
    }

    public function test_scan_routes_use_non_enumerable_ulid_and_block_sequential_integer_ids(): void
    {
        $scan = ImageScan::factory()->authentic()->create();

        $this->assertTrue(Str::isUlid($scan->public_id));
        $this->get('/scans/'.$scan->id)->assertNotFound();
        $this->get('/scans/'.$scan->public_id)->assertOk();
    }

    public function test_upload_endpoint_throttles_excessive_requests_to_protect_gemini_quota(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/scans', [])->assertUnprocessable();
        }

        $throttled = $this->postJson('/scans', []);
        $throttled->assertStatus(429)
            ->assertJsonPath('error_category', 'rate_limited');
    }

    public function test_stored_public_image_is_gd_reencoded_to_strip_polyglot_payloads_and_metadata(): void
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
                                        'ai_probability_score' => 20,
                                        'edit_probability_score' => 76,
                                        'verdict' => 'LIKELY_EDITED',
                                        'rubric_breakdown' => [
                                            'lighting_and_shadows' => 'Konsisten.',
                                            'texture_and_noise' => 'Normal.',
                                            'anatomy_and_geometry' => 'Normal.',
                                            'edge_blending' => 'Jejak software.',
                                        ],
                                        'detected_anomalies' => ['Jejak Adobe Photoshop.'],
                                        'confidence_note' => 'Tinggi.',
                                    ], JSON_THROW_ON_ERROR),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $gd = imagecreatetruecolor(64, 64);
        ob_start();
        imagepng($gd);
        $cleanPngBytes = (string) ob_get_clean();
        unset($gd);

        $polyglotBytes = $cleanPngBytes."\nSoftware: Adobe Photoshop 2026\n<?php system('id'); ?>";
        $tempUpload = UploadedFile::fake()->createWithContent('..\\evil<script>alert(1)</script>.png', $polyglotBytes);

        $this->post('/scans', ['photo' => $tempUpload])->assertRedirect();

        $scan = ImageScan::query()->firstOrFail();

        $this->assertTrue((bool) ($scan->exif_data['software_suspicious'] ?? false));
        $this->assertStringNotContainsString('<', $scan->original_filename);
        $this->assertStringNotContainsString('..', $scan->original_filename);

        $storedDiskBytes = (string) Storage::disk('public')->get($scan->image_path);
        $this->assertNotEmpty($storedDiskBytes);
        $this->assertStringNotContainsString('<?php', $storedDiskBytes);
        $this->assertStringNotContainsString('Adobe Photoshop', $storedDiskBytes);

        Http::assertSent(function (HttpClientRequest $request): bool {
            $promptText = (string) data_get($request->data(), 'contents.0.parts.0.text', '');

            return str_contains($promptText, '<untrusted_file_metadata>')
                && ! str_contains($promptText, '<script>');
        });
    }

    public function test_upstream_errors_do_not_leak_internal_google_project_details(): void
    {
        Storage::fake('public');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => [
                    'code' => 500,
                    'message' => 'Internal error on Google Cloud Project #998877665544 metric.',
                    'status' => 'INTERNAL',
                ],
            ], 500),
        ]);

        $photo = UploadedFile::fake()->image('sampel.jpg', 200, 200);

        $response = $this->from('/')->post('/scans', ['photo' => $photo]);

        $response->assertRedirect('/');
        $errorFlash = (string) session('analysis_error');
        $this->assertNotEmpty($errorFlash);
        $this->assertStringNotContainsString('998877665544', $errorFlash);
    }
}
