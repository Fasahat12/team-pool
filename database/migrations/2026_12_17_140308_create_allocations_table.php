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
        Schema::create('allocations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('allocation_run_id')
                ->constrained()
                ->restrictOnDelete();

            $table->unsignedBigInteger('member_id');
            $table->string('member_name');
            $table->unsignedInteger('weight');
            $table->unsignedBigInteger('amount_cents');

            $table->unique(['allocation_run_id', 'member_id']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('allocations');
    }
};
