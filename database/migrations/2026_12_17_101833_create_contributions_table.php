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
        Schema::create('contributions', function (Blueprint $table) {
            $table->id();

            // Public reference used by the payment provider
            $table->string('reference')->unique();

            // Amount stored in cents
            $table->unsignedBigInteger('amount_cents');

            // pending, paid or refunded
            $table->string('status')->default('pending');

            $table->timestamps();

            $table->index('status');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contributions');
    }
};
