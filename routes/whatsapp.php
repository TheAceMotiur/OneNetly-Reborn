<?php

use App\Http\Controllers\Ai\AutomationSuggestionController;
use App\Http\Controllers\Api\WhatsAppApiController;
use App\Http\Controllers\Automations\AutomationPauseController;
use App\Http\Controllers\WhatsApp\AiAgentController;
use App\Http\Controllers\WhatsApp\ApiKeyController;
use App\Http\Controllers\WhatsApp\AutomationController;
use App\Http\Controllers\WhatsApp\BudgetController;
use App\Http\Controllers\WhatsApp\CampaignController;
use App\Http\Controllers\WhatsApp\CampaignVariantController;
use App\Http\Controllers\WhatsApp\ContactController;
use App\Http\Controllers\WhatsApp\ConversationController;
use App\Http\Controllers\WhatsApp\DashboardController;
use App\Http\Controllers\WhatsApp\DealController;
use App\Http\Controllers\WhatsApp\EmbeddedSignupController;
use App\Http\Controllers\WhatsApp\FlowController;
use App\Http\Controllers\WhatsApp\InboxController;
use App\Http\Controllers\WhatsApp\MessageController;
use App\Http\Controllers\WhatsApp\SavedReplyController;
use App\Http\Controllers\WhatsApp\SettingsController;
use App\Http\Controllers\WhatsApp\TagController;
use App\Http\Controllers\WhatsApp\TemplateController;
use App\Http\Controllers\WhatsApp\TemplateSyncController;
use App\Http\Controllers\WhatsApp\TrackedLinkController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Models\WhatsAppApiKey;
use Illuminate\Support\Facades\Route;

Route::get('w/{link}', TrackedLinkController::class)->name('whatsapp.track');

Route::get('webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->name('webhooks.whatsapp.verify');
Route::post('webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle'])->name('webhooks.whatsapp');

Route::middleware(['auth', 'verified', 'tool:whatsapp'])->prefix('whatsapp')->name('whatsapp.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('index');

    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('settings/test', [SettingsController::class, 'test'])->name('settings.test');

    Route::post('embedded-signup', EmbeddedSignupController::class)->name('embedded-signup');

    Route::post('campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::post('campaigns/{campaign}/send', [CampaignController::class, 'send'])->name('campaigns.send');
    Route::post('campaigns/{campaign}/schedule', [CampaignController::class, 'schedule'])->name('campaigns.schedule');
    Route::post('campaigns/{campaign}/cancel', [CampaignController::class, 'cancel'])->name('campaigns.cancel');
    Route::delete('campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');

    Route::put('automations', [AutomationController::class, 'update'])->name('automations.update');
    Route::put('automations/quiet-hours', [AutomationController::class, 'updateQuietHours'])->name('automations.quiet-hours.update');
    Route::post('automations/test', [AutomationController::class, 'test'])->name('automations.test');
    Route::put('automations/ai-fallback', [AutomationController::class, 'updateAiFallback'])->name('automations.ai-fallback.update');
    Route::put('automations/pause', [AutomationPauseController::class, 'update'])->name('automations.pause.update');
    Route::post('automations/pause/resume', [AutomationPauseController::class, 'resume'])->name('automations.pause.resume');
    Route::post('automations/suggest', AutomationSuggestionController::class)
        ->middleware('throttle:6,1')
        ->name('automations.suggest');
    Route::post('automations/keywords', [AutomationController::class, 'storeKeyword'])->name('automations.keywords.store');
    Route::patch('automations/keywords/{automation}', [AutomationController::class, 'updateKeyword'])->name('automations.keywords.update');
    Route::delete('automations/keywords/{automation}', [AutomationController::class, 'destroyKeyword'])->name('automations.keywords.destroy');

    Route::post('contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::post('contacts/sync', [ContactController::class, 'sync'])->name('contacts.sync');
    Route::patch('contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

    Route::post('inbox', [InboxController::class, 'send'])->name('inbox.send');

    Route::patch('conversations/{conversation}', [ConversationController::class, 'update'])->name('conversations.update');
    Route::post('conversations/{conversation}/read', [ConversationController::class, 'read'])->name('conversations.read');
    Route::post('conversations/{conversation}/notes', [ConversationController::class, 'storeNote'])->name('conversations.notes.store');

    Route::post('tags', [TagController::class, 'store'])->name('tags.store');
    Route::delete('tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');

    Route::post('saved-replies', [SavedReplyController::class, 'store'])->name('saved-replies.store');
    Route::patch('saved-replies/{savedReply}', [SavedReplyController::class, 'update'])->name('saved-replies.update');
    Route::delete('saved-replies/{savedReply}', [SavedReplyController::class, 'destroy'])->name('saved-replies.destroy');

    Route::get('messages/{message}/media', [MessageController::class, 'media'])->name('messages.media');
    Route::patch('messages/{message}', [MessageController::class, 'update'])->name('messages.update');
    Route::delete('messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
    Route::post('messages/{message}/retry', [MessageController::class, 'retry'])->name('messages.retry');

    Route::post('templates', [TemplateController::class, 'store'])->name('templates.store');
    Route::post('templates/sync', TemplateSyncController::class)->name('templates.sync');
    Route::patch('templates/{template}', [TemplateController::class, 'update'])->name('templates.update');
    Route::delete('templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');

    Route::post('flows', [FlowController::class, 'store'])->name('flows.store');
    Route::patch('flows/{flow}', [FlowController::class, 'update'])->name('flows.update');
    Route::delete('flows/{flow}', [FlowController::class, 'destroy'])->name('flows.destroy');

    Route::post('deals', [DealController::class, 'store'])->name('deals.store');
    Route::patch('deals/{deal}', [DealController::class, 'update'])->name('deals.update');
    Route::delete('deals/{deal}', [DealController::class, 'destroy'])->name('deals.destroy');
    Route::post('deals/{deal}/tasks', [DealController::class, 'storeTask'])->name('deals.tasks.store');
    Route::patch('deals/{deal}/tasks/{task}', [DealController::class, 'toggleTask'])->name('deals.tasks.toggle');

    Route::post('campaigns/{campaign}/variants', [CampaignVariantController::class, 'store'])->name('campaigns.variants.store');
    Route::delete('campaigns/{campaign}/variants/{variant}', [CampaignVariantController::class, 'destroy'])->name('campaigns.variants.destroy');

    Route::put('budget', [BudgetController::class, 'update'])->name('budget.update');
    Route::put('ai-agent', [AiAgentController::class, 'update'])->name('ai-agent.update');

    Route::post('api-keys', [ApiKeyController::class, 'store'])->name('api-keys.store');
    Route::delete('api-keys/{apiKey}', [ApiKeyController::class, 'destroy'])->name('api-keys.destroy');
});

Route::middleware(['throttle:60,1'])->prefix('api/whatsapp')->name('api.whatsapp.')->group(function (): void {
    Route::get('contacts', [WhatsAppApiController::class, 'contacts'])
        ->middleware('whatsapp.api:'.WhatsAppApiKey::SCOPE_CONTACTS_READ)
        ->name('contacts');
    Route::post('messages', [WhatsAppApiController::class, 'sendMessage'])
        ->middleware('whatsapp.api:'.WhatsAppApiKey::SCOPE_MESSAGES_SEND)
        ->name('messages.send');
    Route::get('campaigns', [WhatsAppApiController::class, 'campaigns'])
        ->middleware('whatsapp.api:'.WhatsAppApiKey::SCOPE_CAMPAIGNS_READ)
        ->name('campaigns');
    Route::post('campaigns', [WhatsAppApiController::class, 'createCampaign'])
        ->middleware('whatsapp.api:'.WhatsAppApiKey::SCOPE_CAMPAIGNS_WRITE)
        ->name('campaigns.store');
    Route::get('deals', [WhatsAppApiController::class, 'deals'])
        ->middleware('whatsapp.api:'.WhatsAppApiKey::SCOPE_DEALS_READ)
        ->name('deals');
});
