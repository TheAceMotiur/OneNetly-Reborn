<?php

use App\Http\Controllers\EmailMarketing\AutomationController;
use App\Http\Controllers\EmailMarketing\CampaignController;
use App\Http\Controllers\EmailMarketing\DashboardController;
use App\Http\Controllers\EmailMarketing\SequenceController;
use App\Http\Controllers\EmailMarketing\SettingsController;
use App\Http\Controllers\EmailMarketing\SubscriberController;
use App\Http\Controllers\EmailMarketing\TrackingController;
use Illuminate\Support\Facades\Route;

Route::get('email/track/open/{campaign}/{subscriber}', [TrackingController::class, 'open'])
    ->middleware('signed')
    ->name('email.track.open');

Route::get('email/track/click/{campaign}/{subscriber}', [TrackingController::class, 'click'])
    ->middleware('signed')
    ->name('email.track.click');

Route::middleware(['auth', 'verified', 'tool:email'])->prefix('email-marketing')->name('email-marketing.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('index');

    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::post('campaigns/{campaign}/send', [CampaignController::class, 'send'])->name('campaigns.send');
    Route::post('campaigns/{campaign}/cancel', [CampaignController::class, 'cancel'])->name('campaigns.cancel');
    Route::delete('campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');

    Route::put('automations', [AutomationController::class, 'update'])->name('automations.update');

    Route::post('sequences', [SequenceController::class, 'store'])->name('sequences.store');
    Route::patch('sequences/{sequence}', [SequenceController::class, 'update'])->name('sequences.update');
    Route::delete('sequences/{sequence}', [SequenceController::class, 'destroy'])->name('sequences.destroy');
    Route::post('sequences/{sequence}/steps', [SequenceController::class, 'storeStep'])->name('sequences.steps.store');
    Route::patch('sequences/{sequence}/steps/{step}', [SequenceController::class, 'updateStep'])->name('sequences.steps.update');
    Route::delete('sequences/{sequence}/steps/{step}', [SequenceController::class, 'destroyStep'])->name('sequences.steps.destroy');

    Route::post('subscribers', [SubscriberController::class, 'store'])->name('subscribers.store');
    Route::patch('subscribers/{subscriber}', [SubscriberController::class, 'update'])->name('subscribers.update');
    Route::post('subscribers/sync', [SubscriberController::class, 'sync'])->name('subscribers.sync');
    Route::get('subscribers/export', [SubscriberController::class, 'export'])->name('subscribers.export');
    Route::delete('subscribers/{subscriber}', [SubscriberController::class, 'destroy'])->name('subscribers.destroy');
});
