<?php

use App\Http\Controllers\ImageScanController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ImageScanController::class, 'create'])->name('scans.create');
Route::post('/scans', [ImageScanController::class, 'store'])->name('scans.store');
Route::get('/scans/{scan}', [ImageScanController::class, 'show'])->whereNumber('scan')->name('scans.show');
Route::get('/history', [ImageScanController::class, 'history'])->name('scans.history');
