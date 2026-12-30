<?php

namespace Database\Seeders;

use App\Models\ImageScan;
use Illuminate\Database\Seeder;

class ImageScanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ImageScan::factory()->authentic()->create();
        ImageScan::factory()->edited()->create();
        ImageScan::factory()->aiGenerated()->create();
        ImageScan::factory()->inconclusive()->create();
    }
}
