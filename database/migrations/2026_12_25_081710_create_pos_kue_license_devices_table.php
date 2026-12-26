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
        Schema::create('pos_kue_license_devices', function (Blueprint $table) {
            $table->id();

            $table->foreignId('license_id')
                ->constrained('licenses')
                ->cascadeOnDelete();

            $table->string('device_uuid', 100)->unique();
            $table->string('device_name', 150)->nullable();
            $table->string('platform', 30)->default('android');
            $table->string('app_version', 30)->nullable();

            $table->enum('status', [
                'active',
                'replaced',
                'revoked',
            ])->default('active');

            $table->timestamp('activated_at');
            $table->timestamp('last_validated_at')->nullable();
            $table->timestamp('offline_valid_until')->nullable();

            $table->timestamps();

            $table->index(['license_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pos_kue_license_devices');
    }
};
