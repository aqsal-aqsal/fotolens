<?php

namespace App\Console\Commands;

use App\Services\ImageUploadService;
use Illuminate\Console\Command;

class PruneExpiredScansCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scans:prune {--hours= : Batas usia maksimum arsip dalam jam sebelum dihapus otomatis}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Bersihkan arsip analisis foto beserta berkas WebP/ELA yang melewati batas masa simpan';

    public function handle(ImageUploadService $imageUploadService): int
    {
        $hoursOption = $this->option('hours');
        $overrideHours = is_numeric($hoursOption) ? max(1, (int) $hoursOption) : null;

        $deletedCount = $imageUploadService->pruneExpiredAndOverflowScans($overrideHours);

        $this->info("Pembersihan selesai: {$deletedCount} arsip foto kedaluwarsa dihapus.");

        return self::SUCCESS;
    }
}
