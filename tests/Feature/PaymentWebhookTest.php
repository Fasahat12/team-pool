<?php

namespace Tests\Feature;

use App\Jobs\ProcessPaymentWebhook;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use App\Models\Contribution;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_signature_dispatches_job(): void
    {
        Queue::fake();

        config(['services.webhook.secret' => 'test-secret']);

        $payload = [
            'id' => 'evt_001',
            'type' => 'payment.succeeded',
            'created' => time(),
            'data' => [
                'contribution_id' => 'con_001',
                'amount_cents' => 1000,
            ],
        ];

        $rawBody = json_encode($payload);

        $signature = hash_hmac(
            'sha256',
            $rawBody,
            'test-secret'
        );

        $response = $this->call(
            'POST',
            '/webhooks/payments',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_SIGNATURE' => $signature,
            ],
            $rawBody
        );

        $response->assertStatus(200);

        Queue::assertPushed(ProcessPaymentWebhook::class);
    }

    public function test_invalid_signature_does_not_dispatch_job(): void
    {
        Queue::fake();

        config(['services.webhook.secret' => 'test-secret']);

        $payload = [
            'id' => 'evt_001',
            'type' => 'payment.succeeded',
            'created' => time(),
            'data' => [
                'contribution_id' => 'con_001',
                'amount_cents' => 1000,
            ],
        ];

        $response = $this->postJson(
            '/webhooks/payments',
            $payload,
            ['X-Signature' => 'invalid-signature']
        );

        $response->assertStatus(401);

        Queue::assertNothingPushed();
    }

    public function test_duplicate_event_is_not_processed_twice(): void
    {
        $contribution = Contribution::create([
            'reference' => 'con_001',
            'amount_cents' => 1000,
            'status' => 'pending',
        ]);

        $payload = [
            'id' => 'evt_001',
            'type' => 'payment.succeeded',
            'created' => time(),
            'data' => [
                'contribution_id' => 'con_001',
                'amount_cents' => 1000,
            ],
        ];

        (new ProcessPaymentWebhook($payload))->handle();

        $this->assertEquals('paid', $contribution->fresh()->status);

        $contribution->refresh();
        // Change the status to detect unwanted reprocessing.
        $contribution->update(['status' => 'pending']);

        // Process the same event again.
        (new ProcessPaymentWebhook($payload))->handle();

        $this->assertDatabaseCount('webhook_events', 1);

        $this->assertEquals('pending', $contribution->fresh()->status);
    }

    public function test_refund_before_success_remains_refunded(): void
    {
        $contribution = Contribution::create([
            'reference' => 'con_001',
            'amount_cents' => 1000,
            'status' => 'pending',
        ]);

        $payload = [
            'id' => 'evt_002',
            'type' => 'payment.refunded',
            'created' => time(),
            'data' => [
                'contribution_id' => 'con_001',
                'amount_cents' => 1000,
            ],
        ];

        // Refund arrives first.
        (new ProcessPaymentWebhook($payload))->handle();

        $this->assertEquals(
            'refunded',
            $contribution->fresh()->status
        );

        // An earlier payment success arrives late.
        $payload['id'] = 'evt_001';
        $payload['type'] = 'payment.succeeded';
        $payload['created'] -= 60;

        (new ProcessPaymentWebhook($payload))->handle();

        $this->assertEquals(
            'refunded',
            $contribution->fresh()->status
        );

        $this->assertDatabaseCount('webhook_events', 2);
    }

    public function test_invalid_payload_is_rejected(): void
    {
        Queue::fake();

        config(['services.webhook.secret' => 'test-secret']);

        $payload = [
            'id' => 'evt_001',
            'type' => 'payment.succeeded',
            'created' => time(),
            'data' => [
                'contribution_id' => 'con_001',
                'amount_cents' => -1000,
            ],
        ];

        $rawBody = json_encode($payload);

        $signature = hash_hmac(
            'sha256',
            $rawBody,
            'test-secret'
        );

        $response = $this->call(
            'POST',
            '/webhooks/payments',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_SIGNATURE' => $signature,
            ],
            $rawBody
        );

        $response->assertStatus(422);

        Queue::assertNothingPushed();
    }

    public function test_missing_contribution_rolls_back_event(): void
    {
        $payload = [
            'id' => 'evt_001',
            'type' => 'payment.succeeded',
            'created' => time(),
            'data' => [
                'contribution_id' => 'non_existent',
                'amount_cents' => 1000,
            ],
        ];

        try {
            (new ProcessPaymentWebhook($payload))->handle();

            $this->fail('Expected exception was not thrown.');
        } catch (\RuntimeException $exception) {
            $this->assertEquals(
                'Contribution not found.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount('webhook_events', 0);
    }
}
