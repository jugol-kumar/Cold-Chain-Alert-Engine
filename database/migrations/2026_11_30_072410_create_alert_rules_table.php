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
        Schema::create('alert_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('sensor_id')->constrained()->restrictOnDelete();
            $table->string('operator', 1);
            $table->decimal('threshold', 8, 2);
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->string('state', 20)->default('ok');
            $table->dateTime('active_from')->useCurrent();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'sensor_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alert_rules');
    }
};
