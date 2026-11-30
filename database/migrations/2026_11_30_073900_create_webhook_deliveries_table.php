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
        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('webhook_event_id')->constrained()->restrictOnDelete();
            $table->foreignId('webhook_endpoint_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('attempt_count')->default(0);
            $table->unsignedInteger('max_attempts')->default(6);
            $table->unsignedSmallInteger('last_response_code')->nullable();
            $table->dateTime('next_retry_at')->nullable();
            $table->dateTime('processing_started_at')->nullable();
            $table->timestamps();

            $table->unique(['webhook_event_id', 'webhook_endpoint_id']);
            $table->index(['tenant_id', 'webhook_endpoint_id', 'status']);
            $table->index(['status', 'next_retry_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
    }
};
