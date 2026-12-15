<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\VTigerController;
use App\Http\Controllers\WaWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/wa/webhook', [WaWebhookController::class, 'verify'])
    ->withoutMiddleware('web')
    ->name('wa.webhook.verify');
Route::post('/wa/webhook', [WaWebhookController::class, 'ingest'])
    ->withoutMiddleware('web')
    ->name('wa.webhook.ingest');

Route::middleware('wa.bearer')->group(function () {
    Route::get('/wa/suppressions', [MachineController::class, 'suppressions'])
        ->withoutMiddleware('web')
        ->name('wa.suppressions');
    Route::post('/inbound/record-send', [MachineController::class, 'recordSend'])
        ->withoutMiddleware('web')
        ->name('wa.record_send');
});

Route::get('/login', [LoginController::class, 'show'])->middleware('guest')->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect('/inbox'))->name('home');
    Route::get('/inbox', [InboxController::class, 'contacts'])->name('inbox');
    Route::get('/inbox/{contact}', [InboxController::class, 'thread'])->name('inbox.thread');
    Route::get('/media/{message}', [InboxController::class, 'downloadMedia'])->name('inbox.media.download');
    Route::post('/inbox/{contact}/reply', [InboxController::class, 'reply'])->name('inbox.reply');
    Route::post('/inbox/{contact}/template', [InboxController::class, 'template'])->name('inbox.template');
    Route::post('/inbox/{contact}/send-document', [InboxController::class, 'sendDocument'])->name('inbox.send.document');
    Route::post('/inbox/{contact}/opt-out', [InboxController::class, 'optOut'])->name('inbox.optout');
    
    // Campaign routes
    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('/campaigns/send', [CampaignController::class, 'send'])->name('campaigns.send');
    
    Route::get('/debug-templates', function () {
        $token = config('whatsapp.token');
        $wabaId = config('whatsapp.waba_id');
        $res = \Illuminate\Support\Facades\Http::withToken($token)
            ->timeout(8)
            ->get("https://graph.facebook.com/v20.0/{$wabaId}/message_templates", [
                'fields' => 'name,status,language,components',
                'limit' => 200,
            ]);
        return response()->json([
            'status' => $res->status(),
            'headers' => $res->headers(),
            'body' => $res->json(),
        ]);
    })->name('debug.templates');
});

// VTiger CRM Integration API (no auth required, uses bearer token)
Route::prefix('api/vtiger/whatsapp')->middleware('wa.bearer')->group(function () {
    Route::post('/send', [VTigerController::class, 'send']);
    Route::post('/send-template', [VTigerController::class, 'sendTemplate']);
    Route::post('/send-document', [VTigerController::class, 'sendDocument']);
    Route::post('/send-welcome-template', [VTigerController::class, 'sendWelcomeTemplate']);
    Route::post('/check-suppression', [VTigerController::class, 'checkSuppression']);
    Route::post('/message-history', [VTigerController::class, 'messageHistory']);
});
