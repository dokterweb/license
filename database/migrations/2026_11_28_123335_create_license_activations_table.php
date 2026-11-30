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
        Schema::create('license_activations', function (Blueprint $table) {
            $table->id();

            // Satu lisensi hanya boleh memiliki satu aktivasi
            $table->foreignId('license_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            // Identitas unik akun Google
            $table->string('google_sub')->unique();

            $table->string('google_email');

            $table->timestamp('activated_at');
            $table->timestamp('last_seen_at')->nullable();

            $table->enum('status', [
                'active',
                'deactivated',
            ])->default('active');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('license_activations');
    }
};
