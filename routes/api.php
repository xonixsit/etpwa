<?php

use App\Http\Controllers\VTigerController;
use App\Http\Controllers\MachineController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| WhatsApp API Routes
|--------------------------------------------------------------------------
|
| These routes are used for external integrations (VTiger CRM, etc.)
| Authentication: Bearer token via wa.bearer middleware
|
*/

Route::middleware('wa.bearer')->group(function () {

    // VTiger CRM integration endpoints
    Route::prefix('vtiger')->group(function () {
        Route::post('/whatsapp/send', [VTigerController::class, 'send']);
        Route::post('/whatsapp/send-template', [VTigerController::class, 'sendTemplate']);
        Route::post('/whatsapp/check-suppression', [VTigerController::class, 'checkSuppression']);
        Route::get('/whatsapp/message-history', [VTigerController::class, 'messageHistory']);
    });

    // Machine-to-machine endpoints (existing)
    Route::get('/wa/suppressions', [MachineController::class, 'suppressions']);
    Route::post('/inbound/record-send', [MachineController::class, 'recordSend']);
});
