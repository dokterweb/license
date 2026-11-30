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
        Schema::table('license_activations', function (Blueprint $table) {
            $table->dropUnique('license_activations_google_sub_unique');
            $table->index('google_sub');
        });
    }

    public function down(): void
    {
        Schema::table('license_activations', function (Blueprint $table) {
            $table->dropIndex(['google_sub']);
            $table->unique('google_sub');
        });
    }
};
