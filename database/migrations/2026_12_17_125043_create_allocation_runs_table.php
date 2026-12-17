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
        Schema::create('allocation_runs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pool_id')
                ->constrained()
                ->restrictOnDelete();

            $table->unsignedBigInteger('total_cents');

            $table->foreignId('supersedes_id')
                ->nullable()
                ->unique()
                ->constrained('allocation_runs')
                ->restrictOnDelete();

            $table->text('reason')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('allocation_runs');
    }
};
