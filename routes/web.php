<?php

use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\AdsTxtController;
use App\Http\Controllers\Ai\AssistantController;
use App\Http\Controllers\Ai\FeedbackController;
use App\Http\Controllers\Ai\KnowledgeController;
use App\Http\Controllers\Ai\KnowledgeDocumentController;
use App\Http\Controllers\Ai\UsageController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AnalyticsExportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\PaddleCheckoutPageController;
use App\Http\Controllers\PaddleWebhookController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PayPalWebhookController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SquareWebhookController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::post('ai/assist', AssistantController::class)
        ->middleware('throttle:10,1')
        ->name('ai.assist');
    Route::post('ai/assist/stream', [AssistantController::class, 'stream'])
        ->middleware('throttle:10,1')
        ->name('ai.assist.stream');
    Route::post('ai/feedback', FeedbackController::class)
        ->middleware('throttle:60,1')
        ->name('ai.feedback');

    Route::get('knowledge', [KnowledgeController::class, 'index'])->name('knowledge.index');
    Route::post('knowledge', [KnowledgeController::class, 'store'])->name('knowledge.store');
    Route::patch('knowledge/{entry}', [KnowledgeController::class, 'update'])->name('knowledge.update');
    Route::delete('knowledge/{entry}', [KnowledgeController::class, 'destroy'])->name('knowledge.destroy');

    Route::post('knowledge/documents', [KnowledgeDocumentController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('knowledge.documents.store');
    Route::delete('knowledge/documents/{document}', [KnowledgeDocumentController::class, 'destroy'])
        ->name('knowledge.documents.destroy');
    Route::get('ai/usage', UsageController::class)->name('ai.usage');

    Route::get('analytics', AnalyticsController::class)->name('analytics');
    Route::get('analytics/export', AnalyticsExportController::class)->name('analytics.export');
    Route::get('purchases', [PurchaseController::class, 'index'])->name('purchases.index');
});

Route::get('pricing', [PricingController::class, 'index'])->name('pricing.index');

Route::get('docs', DocsController::class)->name('docs');

Route::get('leaderboard', LeaderboardController::class)->name('leaderboard');

Route::get('status', StatusController::class)->name('status');

Route::get('pay', PaddleCheckoutPageController::class)->name('paddle.pay');

Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('ads.txt', AdsTxtController::class)->name('ads.txt');

Route::middleware(['auth'])->group(function () {
    Route::post('impersonation/stop', [ImpersonationController::class, 'destroy'])->name('impersonation.stop');
    Route::post('purchase', [PurchaseController::class, 'store'])->name('purchase.store');
    Route::post('purchase/trial/{plan}', [PurchaseController::class, 'trial'])->name('purchase.trial');
    Route::get('purchase/return/{purchase}', [PurchaseController::class, 'getReturn'])->name('purchase.return');
});

Route::get('purchase/cancel', [PurchaseController::class, 'getCancel'])->name('purchase.cancel');

Route::post('webhooks/paypal', PayPalWebhookController::class)->name('webhooks.paypal');
Route::post('webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');
Route::post('webhooks/paddle', PaddleWebhookController::class)->name('webhooks.paddle');
Route::post('webhooks/square', SquareWebhookController::class)->name('webhooks.square');

Route::get('terms', [PageController::class, 'terms'])->name('pages.terms');
Route::get('privacy', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('refunds', [PageController::class, 'refunds'])->name('pages.refunds');

require __DIR__.'/admin.php';
require __DIR__.'/settings.php';
require __DIR__.'/whatsapp.php';
require __DIR__.'/sms.php';
require __DIR__.'/facebook.php';
require __DIR__.'/email-marketing.php';
require __DIR__.'/instagram.php';
require __DIR__.'/twitter.php';
require __DIR__.'/resume.php';
require __DIR__.'/widget.php';
require __DIR__.'/short-links.php';
require __DIR__.'/bio.php';
