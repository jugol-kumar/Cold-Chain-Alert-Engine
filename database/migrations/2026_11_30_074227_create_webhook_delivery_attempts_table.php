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
        Schema::create('webhook_delivery_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('webhook_delivery_id')->constrained()->restrictOnDelete();
            $table->foreignId('webhook_event_id')->constrained()->restrictOnDelete();
            $table->foreignId('webhook_endpoint_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->string('status', 20);
            $table->unsignedSmallInteger('response_code')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->dateTime('next_retry_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['webhook_delivery_id', 'attempt_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_delivery_attempts');
    }
};
