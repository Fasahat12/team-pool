<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookController;

Route::post('/webhooks/payments', [WebhookController::class, 'handle'])
    ->middleware('throttle:60,1');
