<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessPaymentWebhook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\PaymentWebhookRequest;
use Illuminate\Support\Facades\Validator;
use Throwable;

class WebhookController extends Controller
{
    public function handle(Request $request)
    {
        try {
            $secret = config('services.webhook.secret');

            $signature = $request->header('X-Signature');

            if (!$secret || !$signature) {
                return response()->json([
                    'message' => 'Invalid signature'
                ], 401);
            }

            // Get the original, unmodified request body
            $rawBody = $request->getContent();

            // Generate our own signature
            $expectedSignature = hash_hmac(
                'sha256',
                $rawBody,
                $secret
            );

            // Compare signatures safely
            if (!hash_equals($expectedSignature, $signature)) {
                return response()->json([
                    'message' => 'Invalid signature'
                ], 401);
            }

            // Decode JSON only after signature verification
            $payload = json_decode($rawBody, true);

            if (!is_array($payload)) {
                return response()->json([
                    'message' => 'Invalid payload',
                ], 422);
            }

            $validator = Validator::make(
                $payload,
                (new PaymentWebhookRequest())->rules()
            );

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Invalid payload',
                ], 422);
            }

            // Send processing to the background
            ProcessPaymentWebhook::dispatch($validator->validated());

            return response()->json([
                'message' => 'Webhook received'
            ], 200);
        } catch (Throwable $ex) {
            Log::error('WebhookController handle function exception ' . $ex->getMessage() . ', File: ' . $ex->getFile() . ', Line: ' . $ex->getLine());
        }
    }
}
