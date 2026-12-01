<?php

use App\Http\Controllers\Automations\AutomationFlowController;
use App\Http\Controllers\Automations\AutomationPauseController;
use App\Http\Controllers\Facebook\AutomationController;
use App\Http\Controllers\Facebook\DashboardController;
use App\Http\Controllers\Facebook\InboxController;
use App\Http\Controllers\Facebook\SettingsController;
use App\Http\Controllers\FacebookWebhookController;
use App\Http\Controllers\MetaConnectionController;
use Illuminate\Support\Facades\Route;

Route::get('webhooks/facebook', [FacebookWebhookController::class, 'verify'])->name('webhooks.facebook.verify');
Route::post('webhooks/facebook', [FacebookWebhookController::class, 'handle'])->name('webhooks.facebook');

Route::middleware(['auth', 'verified'])->prefix('connect/meta')->name('meta.')->group(function (): void {
    Route::get('/', [MetaConnectionController::class, 'redirect'])->name('connect');
    Route::get('callback', [MetaConnectionController::class, 'callback'])->name('callback');
    Route::get('pages', [MetaConnectionController::class, 'choose'])->name('choose');
    Route::post('pages', [MetaConnectionController::class, 'select'])->name('select');
});

Route::middleware(['auth', 'verified', 'tool:facebook'])->prefix('facebook')->name('facebook.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('index');

    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('settings/test', [SettingsController::class, 'test'])->name('settings.test');

    Route::put('automations', [AutomationController::class, 'update'])->name('automations.update');
    Route::post('automations/keywords', [AutomationController::class, 'storeKeyword'])->name('automations.keywords.store');
    Route::patch('automations/keywords/{automation}', [AutomationController::class, 'updateKeyword'])->name('automations.keywords.update');
    Route::delete('automations/keywords/{automation}', [AutomationController::class, 'destroyKeyword'])->name('automations.keywords.destroy');

    Route::post('automations/flows', [AutomationFlowController::class, 'store'])->name('automations.flows.store');
    Route::patch('automations/flows/{flow}', [AutomationFlowController::class, 'update'])->name('automations.flows.update');
    Route::delete('automations/flows/{flow}', [AutomationFlowController::class, 'destroy'])->name('automations.flows.destroy');
    Route::post('automations/flows/{flow}/simulate', [AutomationFlowController::class, 'simulate'])->name('automations.flows.simulate');

    Route::put('automations/pause', [AutomationPauseController::class, 'update'])->name('automations.pause.update');
    Route::post('automations/pause/resume', [AutomationPauseController::class, 'resume'])->name('automations.pause.resume');

    Route::post('inbox', [InboxController::class, 'send'])->name('inbox.send');
});
