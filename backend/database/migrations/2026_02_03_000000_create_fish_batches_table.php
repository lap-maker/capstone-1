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
        Schema::create('fish_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('batch_code')->unique();
            $table->string('species');
            $table->decimal('weight_kg', 8, 2);
            $table->timestamp('start_time')->nullable();
            $table->decimal('target_moisture', 5, 2)->nullable();
            $table->decimal('current_moisture', 5, 2)->nullable();
            $table->enum('status', ['pending', 'drying', 'completed', 'halted'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fish_batches');
    }
};
