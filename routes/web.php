<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ContentAdminController;
use App\Http\Controllers\Admin\SalesAdminController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicMetaController;
use App\Http\Controllers\QuickLoginController;
use App\Http\Controllers\ScanToPdfController;
use App\Http\Controllers\SocialiteController;
use App\Http\Controllers\ToolController;
use App\Http\Middleware\EnsureToolAccess;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallController::class, 'index'])->name('install.index');
Route::post('/install/test-db', [InstallController::class, 'testDatabase'])->name('install.test-db');
Route::post('/install', [InstallController::class, 'store'])->name('install.store');

Route::get('/robots.txt', [PublicMetaController::class, 'robots'])->name('seo.robots');
Route::get('/ads.txt', [PublicMetaController::class, 'adsTxt'])->name('ads.txt');
Route::get('/sitemap.xml', [PublicMetaController::class, 'sitemap'])->name('seo.sitemap');
Route::post('/locale/{code}', [PublicMetaController::class, 'switchLocale'])->name('locale.switch');

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware(EnsureToolAccess::class)->group(function (): void {
    Route::get('/tools/scan-to-pdf', [ScanToPdfController::class, 'show'])
        ->defaults('slug', 'scan-to-pdf')->name('tools.scan');
    Route::get('/tools/{slug}', [ToolController::class, 'show'])->name('tools.show');
    Route::post('/tools/{slug}/local-export', [ToolController::class, 'localExport'])
        ->middleware('throttle:20,1')->name('tools.local-export');
    Route::post('/tools/{slug}', [ToolController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('tools.store');
});

Route::get('/jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
Route::get('/jobs/{job}/status', [JobController::class, 'status'])->name('jobs.status');
Route::get('/jobs/{job}/download', [JobController::class, 'download'])
    ->middleware('signed')
    ->name('jobs.download');

Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/pricing', [PageController::class, 'pricing'])->name('pricing');
Route::get('/p/{slug}', [ContentController::class, 'showPage'])->name('pages.show');
Route::get('/blog', [ContentController::class, 'blogIndex'])->name('blog.index');
Route::get('/blog/{slug}', [ContentController::class, 'blogShow'])->name('blog.show');
Route::get('/faq', [ContentController::class, 'faq'])->name('faq.index');
Route::get('/contact', [ContentController::class, 'contactShow'])->name('contact.show');
Route::post('/contact', [ContentController::class, 'contactStore'])->middleware('throttle:10,1')->name('contact.store');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/account/jobs', [JobController::class, 'index'])->name('account.jobs');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/dashboard/profile', [ProfileController::class, 'edit'])->name('dashboard.profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('verified')->group(function (): void {
        Route::post('/billing/checkout/{price}', [BillingController::class, 'checkout'])->name('billing.checkout');
        Route::get('/billing', [BillingController::class, 'portal'])->name('billing.portal');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::patch('/theme-builder/{kind}', [AdminDashboardController::class, 'updateLayouts'])
            ->whereIn('kind', ['header', 'footer'])->name('theme-builder.update');
        Route::patch('/settings', [AdminDashboardController::class, 'updateSettings'])->name('settings.update');
        Route::post('/settings/test-email', [AdminDashboardController::class, 'sendTestEmail'])->name('settings.test-email');
        Route::post('/cleanup', [AdminDashboardController::class, 'runCleanup'])->name('cleanup');
        Route::patch('/users/{user}/role', [AdminDashboardController::class, 'updateUserRole'])->name('users.role');
        Route::post('/site-doctor/run', [AdminDashboardController::class, 'runSiteDoctor'])->name('site-doctor.run');
        Route::post('/system-tools/update-upload', [AdminDashboardController::class, 'uploadUpdate'])->name('system-tools.update-upload');
        Route::post('/system-tools/{action}', [AdminDashboardController::class, 'runSystemTool'])->name('system-tools.run');
        Route::get('/backups/{file}/download', [AdminDashboardController::class, 'downloadBackup'])
            ->where('file', '[A-Za-z0-9._-]+\.zip')
            ->name('backups.download');
        Route::delete('/backups/{file}', [AdminDashboardController::class, 'deleteBackup'])
            ->where('file', '[A-Za-z0-9._-]+\.zip')
            ->name('backups.destroy');
        Route::get('/audit-logs', [AdminDashboardController::class, 'auditLogs'])->name('audit-logs.index');
        Route::delete('/audit-logs', [AdminDashboardController::class, 'clearAuditLogs'])->name('audit-logs.clear');
        Route::post('/media', [AdminDashboardController::class, 'uploadMedia'])->name('media.store');
        Route::delete('/media/{media}', [AdminDashboardController::class, 'deleteMedia'])->name('media.destroy');

        Route::prefix('content')->name('content.')->group(function (): void {
            Route::post('/pages', [ContentAdminController::class, 'storePage'])->name('pages.store');
            Route::patch('/pages/{page}', [ContentAdminController::class, 'updatePage'])->name('pages.update');
            Route::delete('/pages/{page}', [ContentAdminController::class, 'destroyPage'])->name('pages.destroy');

            Route::post('/blog-categories', [ContentAdminController::class, 'storeCategory'])->name('categories.store');
            Route::patch('/blog-categories/{category}', [ContentAdminController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/blog-categories/{category}', [ContentAdminController::class, 'destroyCategory'])->name('categories.destroy');

            Route::post('/blog-tags', [ContentAdminController::class, 'storeTag'])->name('tags.store');
            Route::patch('/blog-tags/{tag}', [ContentAdminController::class, 'updateTag'])->name('tags.update');
            Route::delete('/blog-tags/{tag}', [ContentAdminController::class, 'destroyTag'])->name('tags.destroy');

            Route::post('/blog-posts', [ContentAdminController::class, 'storePost'])->name('posts.store');
            Route::patch('/blog-posts/{post}', [ContentAdminController::class, 'updatePost'])->name('posts.update');
            Route::delete('/blog-posts/{post}', [ContentAdminController::class, 'destroyPost'])->name('posts.destroy');

            Route::post('/faqs', [ContentAdminController::class, 'storeFaq'])->name('faqs.store');
            Route::patch('/faqs/{faq}', [ContentAdminController::class, 'updateFaq'])->name('faqs.update');
            Route::delete('/faqs/{faq}', [ContentAdminController::class, 'destroyFaq'])->name('faqs.destroy');

            Route::patch('/messages/{message}/read', [ContentAdminController::class, 'toggleMessageRead'])->name('messages.read');
            Route::delete('/messages/{message}', [ContentAdminController::class, 'destroyMessage'])->name('messages.destroy');
        });

        Route::prefix('sales')->name('sales.')->group(function (): void {
            Route::post('/plans', [SalesAdminController::class, 'storePlan'])->name('plans.store');
            Route::patch('/plans/{plan}', [SalesAdminController::class, 'updatePlan'])->name('plans.update');
            Route::delete('/plans/{plan}', [SalesAdminController::class, 'destroyPlan'])->name('plans.destroy');

            Route::post('/member-plans', [SalesAdminController::class, 'assignMemberPlan'])->name('member-plans.store');
            Route::patch('/member-plans/{memberPlan}', [SalesAdminController::class, 'updateMemberPlanStatus'])->name('member-plans.update');
            Route::delete('/member-plans/{memberPlan}', [SalesAdminController::class, 'destroyMemberPlan'])->name('member-plans.destroy');

            Route::post('/credit-packs', [SalesAdminController::class, 'storeCreditPack'])->name('credit-packs.store');
            Route::delete('/credit-packs/{pack}', [SalesAdminController::class, 'destroyCreditPack'])->name('credit-packs.destroy');

            Route::post('/credit-ledger', [SalesAdminController::class, 'adjustCredits'])->name('credit-ledger.store');

            Route::post('/coupons', [SalesAdminController::class, 'storeCoupon'])->name('coupons.store');
            Route::patch('/coupons/{coupon}', [SalesAdminController::class, 'updateCoupon'])->name('coupons.update');
            Route::patch('/coupons/{coupon}/toggle', [SalesAdminController::class, 'toggleCoupon'])->name('coupons.toggle');
            Route::delete('/coupons/{coupon}', [SalesAdminController::class, 'destroyCoupon'])->name('coupons.destroy');

            Route::post('/regional-prices', [SalesAdminController::class, 'storeRegionalPrice'])->name('regional-prices.store');
            Route::delete('/regional-prices/{regionalPrice}', [SalesAdminController::class, 'destroyRegionalPrice'])->name('regional-prices.destroy');

            Route::post('/taxes', [SalesAdminController::class, 'storeTaxRate'])->name('taxes.store');
            Route::delete('/taxes/{taxRate}', [SalesAdminController::class, 'destroyTaxRate'])->name('taxes.destroy');

            Route::post('/payments', [SalesAdminController::class, 'storePayment'])->name('payments.store');
            Route::patch('/payments/{payment}/status', [SalesAdminController::class, 'updatePaymentStatus'])->name('payments.status');
            Route::delete('/payments/{payment}', [SalesAdminController::class, 'destroyPayment'])->name('payments.destroy');
        });

        Route::get('/{section}', [AdminDashboardController::class, 'index'])
            ->where('section', '^(?!audit-logs$).*')
            ->name('section');
    });
});

Route::middleware('guest')->group(function (): void {
    Route::post('/login/quick', QuickLoginController::class)->name('login.quick');
    Route::get('/auth/{provider}/redirect', [SocialiteController::class, 'redirect'])
        ->whereIn('provider', ['google', 'github', 'facebook', 'apple'])
        ->name('socialite.redirect');
    Route::get('/auth/{provider}/callback', [SocialiteController::class, 'callback'])
        ->whereIn('provider', ['google', 'github', 'facebook', 'apple'])
        ->name('socialite.callback');
});
