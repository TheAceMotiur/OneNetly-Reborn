<?php

use App\Http\Controllers\Sms\CampaignController;
use App\Http\Controllers\Sms\ContactController;
use App\Http\Controllers\Sms\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('sms')->name('sms.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('index');

    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::post('campaigns/{campaign}/send', [CampaignController::class, 'send'])->name('campaigns.send');
    Route::post('campaigns/{campaign}/schedule', [CampaignController::class, 'schedule'])->name('campaigns.schedule');
    Route::post('campaigns/{campaign}/cancel', [CampaignController::class, 'cancel'])->name('campaigns.cancel');
    Route::delete('campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');

    Route::post('contacts/import', [ContactController::class, 'import'])
        ->middleware('throttle:10,1')
        ->name('contacts.import');
    Route::post('contacts/sync', [ContactController::class, 'sync'])->name('contacts.sync');
    Route::patch('contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');
});
