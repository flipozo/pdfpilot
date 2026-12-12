<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuickLoginController;
use App\Http\Controllers\ScanToPdfController;
use App\Http\Controllers\SocialiteController;
use App\Http\Controllers\ToolController;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallController::class, 'index'])->name('install.index');
Route::post('/install/test-db', [InstallController::class, 'testDatabase'])->name('install.test-db');
Route::post('/install', [InstallController::class, 'store'])->name('install.store');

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

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::patch('/settings', [AdminDashboardController::class, 'updateSettings'])->name('settings.update');
        Route::post('/settings/test-email', [AdminDashboardController::class, 'sendTestEmail'])->name('settings.test-email');
        Route::post('/cleanup', [AdminDashboardController::class, 'runCleanup'])->name('cleanup');
        Route::patch('/users/{user}/role', [AdminDashboardController::class, 'updateUserRole'])->name('users.role');
        Route::post('/site-doctor/run', [AdminDashboardController::class, 'runSiteDoctor'])->name('site-doctor.run');
        Route::post('/system-tools/{action}', [AdminDashboardController::class, 'runSystemTool'])->name('system-tools.run');
        Route::get('/audit-logs', [AdminDashboardController::class, 'auditLogs'])->name('audit-logs.index');
        Route::delete('/audit-logs', [AdminDashboardController::class, 'clearAuditLogs'])->name('audit-logs.clear');
    });
});

Route::middleware('guest')->group(function (): void {
    Route::post('/login/quick', QuickLoginController::class)->name('login.quick');
    Route::get('/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])
        ->whereIn('provider', ['google', 'github'])
        ->name('socialite.redirect');
    Route::get('/auth/{provider}/callback', [SocialiteController::class, 'callback'])
        ->whereIn('provider', ['google', 'github'])
        ->name('socialite.callback');
});
