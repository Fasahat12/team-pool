<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('webhook_events', function (Blueprint $table) {
        $table->id();

        // Unique ID provided by the payment provider
        $table->string('event_id')->unique();

        // payment.succeeded or payment.refunded
        $table->string('event_type');

        // Which contribution this event belongs to
        $table->string('contribution_id');

        // Amount received in cents
        $table->unsignedBigInteger('amount_cents');

        // When the provider originally created the event
        $table->unsignedBigInteger('provider_created_at');

        // When our application successfully processed it
        $table->timestamp('processed_at')->nullable();

        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
