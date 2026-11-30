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
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('sensor_id')->constrained()->restrictOnDelete();
            $table->foreignId('alert_rule_id')->constrained()->restrictOnDelete();
            $table->string('state', 20)->default('alerting');
            $table->dateTime('breach_started_at');
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->decimal('trigger_value', 8, 2);
            $table->timestamps();

            $table->index(['tenant_id', 'state']);
            $table->index(['tenant_id', 'started_at']);
        });

        DB::statement(
            'CREATE UNIQUE INDEX alerts_one_open_per_rule
             ON alerts (alert_rule_id)
             WHERE ended_at IS NULL'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
