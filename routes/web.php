<?php

use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\CertificateTemplateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventRoleController;
use App\Http\Controllers\Admin\ParticipantController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicClaimController;
use Illuminate\Support\Facades\Route;

// Halaman Publik
Route::get('/', [PublicClaimController::class, 'showForm'])->name('claim.form');
Route::get('/klaim/{template:slug}', [PublicClaimController::class, 'showTemplateForm'])->name('claim.template');
Route::get('/claim/participants', [PublicClaimController::class, 'participants'])
    ->middleware('throttle:30,1')
    ->name('claim.participants');
Route::post('/claim', [PublicClaimController::class, 'store'])
    ->middleware('throttle:15,1')
    ->name('claim.store');
Route::get('/claim/success', [PublicClaimController::class, 'success'])->name('claim.success');
Route::get('/claim/download', [PublicClaimController::class, 'download'])->name('claim.download');
Route::get('/claim/e/{certificate}', [PublicClaimController::class, 'signedDownload'])
    ->middleware('signed')
    ->name('claim.email-download');

// Redirect default Breeze /dashboard ke /admin
Route::redirect('/dashboard', '/admin')->middleware('auth')->name('dashboard');

// Panel Admin
Route::middleware('auth')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::post('templates/preview', [CertificateTemplateController::class, 'preview'])
            ->name('templates.preview');
        Route::post('templates/{template}/batch-zip', [CertificateTemplateController::class, 'batchZip'])
            ->name('templates.batch-zip');
        Route::post('templates/{template}/sync-participants', [CertificateTemplateController::class, 'syncParticipants'])
            ->name('templates.sync-participants');
        Route::resource('templates', CertificateTemplateController::class)
            ->except(['show']);

        Route::resource('roles', EventRoleController::class)
            ->except(['show']);

        Route::get('participants/bulk', [ParticipantController::class, 'bulkForm'])
            ->name('participants.bulk');
        Route::post('participants/bulk', [ParticipantController::class, 'bulkStore'])
            ->name('participants.bulk.store');
        Route::post('participants/import', [ParticipantController::class, 'importCsv'])
            ->name('participants.import');
        Route::get('participants/import/template', [ParticipantController::class, 'downloadTemplate'])
            ->name('participants.import.template');
        Route::post('participants/{participant}/revoke', [ParticipantController::class, 'revoke'])
            ->name('participants.revoke');
        Route::resource('participants', ParticipantController::class)
            ->except(['show']);

        Route::get('certificates', [CertificateController::class, 'index'])
            ->name('certificates.index');
        Route::get('certificates/{certificate}/download', [CertificateController::class, 'download'])
            ->name('certificates.download');
        Route::post('certificates/{certificate}/resend', [CertificateController::class, 'resend'])
            ->name('certificates.resend');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
