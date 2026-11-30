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
        Schema::create('sensors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->string('external_id', 100);
            $table->string('name');
            $table->string('location');
            $table->string('unit', 10)->default('°C');
            $table->unsignedInteger('offline_after_minutes')->default(15);
            $table->dateTime('last_reading_at')->nullable();
            $table->decimal('last_value', 8, 2)->nullable();
            $table->boolean('is_offline')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'external_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sensors');
    }
};
