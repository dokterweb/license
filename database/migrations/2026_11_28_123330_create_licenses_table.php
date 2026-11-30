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
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('license_hash', 64)->unique();

            $table->string('buyer_name');
            $table->string('buyer_email')->nullable();

            $table->enum('status', [
                'active',
                'suspended',
                'revoked',
            ])->default('active');

            $table->timestamp('activated_at')->nullable();

            // NULL = lifetime
            $table->timestamp('expires_at')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['product_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
