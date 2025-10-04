<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdditionalCertificateController;
use App\Http\Controllers\PhotoCropController;

Route::get('/', function () {
    return view('welcome');
});

// Additional Certificate routes
Route::middleware(['auth'])->group(function () {
    Route::get('/additional-certificate/generate/{employee}', [AdditionalCertificateController::class, 'generate'])
        ->name('additional-certificate.generate');
    Route::get('/additional-certificate/print/{employee}', [AdditionalCertificateController::class, 'print'])
        ->name('additional-certificate.print');
    Route::get('/additional-certificate/preview/{employee}', [AdditionalCertificateController::class, 'preview'])
        ->name('additional-certificate.preview');
});

// Photo crop routes
Route::middleware(['auth'])->group(function () {
    Route::post('/admin/upload-cropped-photo', [PhotoCropController::class, 'uploadCroppedPhoto'])
        ->name('admin.upload-cropped-photo');
    Route::post('/admin/remove-passport-photo', [PhotoCropController::class, 'removePassportPhoto'])
        ->name('admin.remove-passport-photo');
});



