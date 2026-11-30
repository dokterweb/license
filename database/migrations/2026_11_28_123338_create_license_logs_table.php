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
        Schema::create('license_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('license_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('event', 100);
            $table->string('google_email')->nullable();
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
        Schema::dropIfExists('license_logs');
    }
};
