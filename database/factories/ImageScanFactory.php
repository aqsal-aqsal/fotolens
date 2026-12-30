<?php

namespace Database\Factories;

use App\Enums\ScanVerdict;
use App\Models\ImageScan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ImageScan>
 */
class ImageScanFactory extends Factory
{
    protected $model = ImageScan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'original_filename' => 'sampel-kamera-'.fake()->numerify('###').'.jpg',
            'image_path' => 'scans/2026/12/sample-'.fake()->uuid().'.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => fake()->numberBetween(180_000, 4_500_000),
            'image_width' => 1920,
            'image_height' => 1280,
            'file_hash' => hash('sha256', fake()->uuid()),
            'exif_data' => [
                'has_exif' => true,
                'camera_make' => 'Sony',
                'camera_model' => 'ILCE-7M4',
                'software' => 'ILCE-7M4 v3.01',
                'software_suspicious' => false,
                'captured_at' => '2026-11-18 14:22:10',
                'exposure_time' => '1/250 s',
                'aperture' => 'f/2.8',
                'iso' => '400',
                'focal_length' => '35 mm',
                'has_gps' => false,
            ],
            'ai_probability_score' => 8,
            'edit_probability_score' => 14,
            'verdict' => ScanVerdict::LikelyAuthentic,
            'rubric_breakdown' => [
                'lighting_and_shadows' => 'Arah cahaya matahari konsisten dengan bayangan lembut pada permukaan objek.',
                'texture_and_noise' => 'Distribusi noise luminans merata sesuai sensor kamera digital tanpa artefak difusi.',
                'anatomy_and_geometry' => 'Garis perspektif arsitektur dan proporsi objek tampak wajar tanpa distorsi.',
                'edge_blending' => 'Transisi ketajaman dari bidang fokus ke latar belakang alami tanpa halo seleksi.',
            ],
            'detected_anomalies' => [],
            'confidence_note' => 'Estimasi didasarkan pada konsistensi metadata EXIF kamera dan ketiadaan artefak sintesis visual yang menonjol.',
            'model_used' => 'gemini-4-neon',
        ];
    }

    public function authentic(): static
    {
        return $this->state(fn (): array => [
            'ai_probability_score' => 6,
            'edit_probability_score' => 12,
            'verdict' => ScanVerdict::LikelyAuthentic,
            'detected_anomalies' => [],
        ]);
    }

    public function edited(): static
    {
        return $this->state(fn (): array => [
            'ai_probability_score' => 15,
            'edit_probability_score' => 82,
            'verdict' => ScanVerdict::LikelyEdited,
            'exif_data' => [
                'has_exif' => true,
                'camera_make' => 'Canon',
                'camera_model' => 'Canon EOS R6',
                'software' => 'Adobe Photoshop 26.2 (Windows)',
                'software_suspicious' => true,
                'captured_at' => '2026-10-04 09:15:00',
            ],
            'detected_anomalies' => [
                'Metadata EXIF mencatat pemrosesan melalui Adobe Photoshop 26.2.',
                'Perbedaan ketajaman noise pada tepi subjek utama mengindikasikan masking lokal.',
            ],
        ]);
    }

    public function aiGenerated(): static
    {
        return $this->state(fn (): array => [
            'mime_type' => 'image/png',
            'original_filename' => 'portrait-render.png',
            'ai_probability_score' => 94,
            'edit_probability_score' => 18,
            'verdict' => ScanVerdict::LikelyAiGenerated,
            'exif_data' => [
                'has_exif' => false,
                'camera_make' => null,
                'camera_model' => null,
                'software' => null,
                'software_suspicious' => false,
                'captured_at' => null,
            ],
            'detected_anomalies' => [
                'Tekstur kulit tampak terlalu halus seperti plastik tanpa pori alami.',
                'Pantulan cahaya pada pupil kiri dan kanan tidak selaras dengan arah sumber cahaya.',
                'Struktur jari pada latar belakang mengalami peleburan kontur khas model difusi.',
            ],
        ]);
    }

    public function inconclusive(): static
    {
        return $this->state(fn (): array => [
            'ai_probability_score' => 44,
            'edit_probability_score' => 48,
            'verdict' => ScanVerdict::Inconclusive,
            'detected_anomalies' => [
                'Resolusi rendah dan artefak kompresi ulang menyamarkan pola noise asli.',
            ],
        ]);
    }
}
