<?php

namespace App\Models;

use App\Enums\ScanVerdict;
use Database\Factories\ImageScanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'public_id',
    'owner_token_hash',
    'original_filename',
    'image_path',
    'ela_image_path',
    'mime_type',
    'file_size',
    'image_width',
    'image_height',
    'file_hash',
    'exif_data',
    'ai_probability_score',
    'edit_probability_score',
    'verdict',
    'rubric_breakdown',
    'detected_anomalies',
    'confidence_note',
    'model_used',
])]
#[Hidden(['owner_token_hash'])]
class ImageScan extends Model
{
    /** @use HasFactory<ImageScanFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (self $scan): void {
            if (! is_string($scan->public_id) || $scan->public_id === '') {
                $scan->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'image_width' => 'integer',
            'image_height' => 'integer',
            'exif_data' => 'array',
            'ai_probability_score' => 'integer',
            'edit_probability_score' => 'integer',
            'verdict' => ScanVerdict::class,
            'rubric_breakdown' => 'array',
            'detected_anomalies' => 'array',
        ];
    }

    public function imageUrl(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }

    public function elaImageUrl(): ?string
    {
        if (! is_string($this->ela_image_path) || $this->ela_image_path === '') {
            return null;
        }

        return Storage::disk('public')->url($this->ela_image_path);
    }

    public function isOwnedBy(string $viewerHash): bool
    {
        return is_string($this->owner_token_hash)
            && $this->owner_token_hash !== ''
            && $viewerHash !== ''
            && hash_equals($this->owner_token_hash, $viewerHash);
    }

    public function deleteStoredFiles(): void
    {
        $disk = Storage::disk('public');

        if (is_string($this->image_path) && $this->image_path !== '' && $disk->exists($this->image_path)) {
            $disk->delete($this->image_path);
        }

        if (is_string($this->ela_image_path) && $this->ela_image_path !== '' && $disk->exists($this->ela_image_path)) {
            $disk->delete($this->ela_image_path);
        }
    }

    public function formattedFileSize(): string
    {
        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 2, ',', '.').' MB';
        }

        if ($this->file_size >= 1024) {
            return number_format($this->file_size / 1024, 1, ',', '.').' KB';
        }

        return $this->file_size.' B';
    }

    public function dimensionsLabel(): string
    {
        if ($this->image_width && $this->image_height) {
            return $this->image_width.' × '.$this->image_height.' px';
        }

        return 'Tidak tersedia';
    }

    /**
     * Map rubric keys to Indonesian display labels.
     *
     * @return array<string, array{title: string, subtitle: string}>
     */
    public static function rubricLabels(): array
    {
        return [
            'lighting_and_shadows' => [
                'title' => 'Pencahayaan & Bayangan',
                'subtitle' => 'Arah datang cahaya, jatuhnya bayangan, dan pantulan pada mata atau kaca',
            ],
            'texture_and_noise' => [
                'title' => 'Tekstur & Pola Noise',
                'subtitle' => 'Bintik alami sensor kamera dibanding kulit yang terlalu mulus atau pola difusi AI',
            ],
            'anatomy_and_geometry' => [
                'title' => 'Anatomi & Geometri',
                'subtitle' => 'Bentuk tangan dan wajah, garis lurus bangunan, serta tulisan di latar belakang',
            ],
            'edge_blending' => [
                'title' => 'Penyambungan Tepi (Edge Blending)',
                'subtitle' => 'Batas rambut dan bahu, bekas potongan seleksi (halo), serta area blur latar',
            ],
        ];
    }
}
