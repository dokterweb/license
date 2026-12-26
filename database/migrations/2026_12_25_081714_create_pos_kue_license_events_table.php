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
        Schema::create('pos_kue_license_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('license_id')
                ->nullable()
                ->constrained('licenses')
                ->nullOnDelete();

            $table->foreignId('device_id')
                ->nullable()
                ->constrained('pos_kue_license_devices')
                ->nullOnDelete();

            $table->string('event', 50);
            $table->text('description')->nullable();
            $table->string('ip_address', 45)->nullable();

            $table->timestamps();

            $table->index('event');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pos_kue_license_events');
    }
};
