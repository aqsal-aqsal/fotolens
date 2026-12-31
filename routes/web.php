<?php

use App\Http\Controllers\ImageScanController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:forensic-web')->group(function (): void {
    Route::get('/', [ImageScanController::class, 'create'])->name('scans.create');
    Route::get('/scans/{scan}', [ImageScanController::class, 'show'])->whereUlid('scan')->name('scans.show');
    Route::delete('/scans/{scan}', [ImageScanController::class, 'destroy'])->whereUlid('scan')->name('scans.destroy');
    Route::get('/history', [ImageScanController::class, 'history'])->name('scans.history');
});

Route::post('/scans', [ImageScanController::class, 'store'])
    ->middleware('throttle:forensic-upload')
    ->name('scans.store');
