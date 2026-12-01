<?php

use App\Http\Controllers\Automations\AutomationFlowController;
use App\Http\Controllers\Automations\AutomationPauseController;
use App\Http\Controllers\Twitter\AutomationController;
use App\Http\Controllers\Twitter\DashboardController;
use App\Http\Controllers\Twitter\PostController;
use App\Http\Controllers\Twitter\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'tool:twitter'])->prefix('twitter')->name('twitter.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('index');

    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('settings/test', [SettingsController::class, 'test'])->name('settings.test');

    Route::post('posts', [PostController::class, 'store'])->name('posts.store');
    Route::post('posts/{post}/publish', [PostController::class, 'publish'])->name('posts.publish');
    Route::post('posts/{post}/schedule', [PostController::class, 'schedule'])->name('posts.schedule');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

    Route::put('automations', [AutomationController::class, 'update'])->name('automations.update');
    Route::post('automations/keywords', [AutomationController::class, 'storeKeyword'])->name('automations.keywords.store');
    Route::patch('automations/keywords/{automation}', [AutomationController::class, 'updateKeyword'])->name('automations.keywords.update');
    Route::delete('automations/keywords/{automation}', [AutomationController::class, 'destroyKeyword'])->name('automations.keywords.destroy');

    Route::post('automations/test', [AutomationController::class, 'test'])->name('automations.test');
    Route::put('automations/quiet-hours', [AutomationController::class, 'updateQuietHours'])->name('automations.quiet-hours.update');

    Route::post('automations/flows', [AutomationFlowController::class, 'store'])->name('automations.flows.store');
    Route::patch('automations/flows/{flow}', [AutomationFlowController::class, 'update'])->name('automations.flows.update');
    Route::delete('automations/flows/{flow}', [AutomationFlowController::class, 'destroy'])->name('automations.flows.destroy');
    Route::post('automations/flows/{flow}/simulate', [AutomationFlowController::class, 'simulate'])->name('automations.flows.simulate');

    Route::put('automations/pause', [AutomationPauseController::class, 'update'])->name('automations.pause.update');
    Route::post('automations/pause/resume', [AutomationPauseController::class, 'resume'])->name('automations.pause.resume');
    Route::post('sync', [AutomationController::class, 'sync'])->name('sync');
});
