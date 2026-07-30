<?php

use App\Http\Controllers\CertificateBatchController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('certificates', [CertificateBatchController::class, 'index'])->name('certificates.index');
    Route::get('certificates/create', [CertificateBatchController::class, 'create'])->name('certificates.create');
    Route::post('certificates', [CertificateBatchController::class, 'store'])->name('certificates.store');
    Route::get('certificates/{batch}', [CertificateBatchController::class, 'show'])->name('certificates.show');
    Route::get('certificates/pdf/{certificate}', [CertificateBatchController::class, 'showCertificatePdf'])->name('certificates.pdf');
    Route::get('certificates/pdf/{certificate}/download', [CertificateBatchController::class, 'downloadCertificatePdf'])->name('certificates.pdf.download');
    Route::delete('certificates/pdf/{certificate}', [CertificateBatchController::class, 'destroyCertificate'])->name('certificates.pdf.destroy');
});
