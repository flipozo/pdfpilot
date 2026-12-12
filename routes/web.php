<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScanToPdfController;
use App\Http\Controllers\ToolController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/tools/scan-to-pdf', [ScanToPdfController::class, 'show'])->name('tools.scan');
Route::get('/tools/{slug}', [ToolController::class, 'show'])->name('tools.show');
Route::post('/tools/{slug}', [ToolController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('tools.store');

Route::get('/jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
Route::get('/jobs/{job}/status', [JobController::class, 'status'])->name('jobs.status');
Route::get('/jobs/{job}/download', [JobController::class, 'download'])
    ->middleware('signed')
    ->name('jobs.download');

Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/account/jobs', [JobController::class, 'index'])->name('account.jobs');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('verified')->group(function (): void {
        Route::post('/billing/checkout/{price}', [BillingController::class, 'checkout'])->name('billing.checkout');
        Route::get('/billing', [BillingController::class, 'portal'])->name('billing.portal');
    });

    Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
});

require __DIR__.'/auth.php';
