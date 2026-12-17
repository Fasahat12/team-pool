<?php

namespace App\Jobs;

use App\Models\Contribution;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProcessPaymentWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public array $payload
    ) {}

    public function handle(): void
    {
        DB::transaction(function () {
            $data = $this->payload['data'];

            // Record the event. The unique event_id prevents duplicates.
            $inserted = DB::table('webhook_events')->insertOrIgnore([
                'event_id' => $this->payload['id'],
                'event_type' => $this->payload['type'],
                'contribution_id' => $data['contribution_id'],
                'amount_cents' => $data['amount_cents'],
                'provider_created_at' => $this->payload['created'],
                'processed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
 
            if (!$inserted) {
                return;
            }

            $contribution = Contribution::where(
                'reference',
                $data['contribution_id']
            )->lockForUpdate()->first();

            if (!$contribution) {
                throw new RuntimeException('Contribution not found.');
            }

            if ($this->payload['type'] === 'payment.succeeded') {
                // Never let a late success overwrite a refund.
                if ($contribution->status === 'pending') {
                    $contribution->update(['status' => 'paid']);
                }
            }

            if ($this->payload['type'] === 'payment.refunded') {
                $contribution->update(['status' => 'refunded']);
            }
        });
    }
}