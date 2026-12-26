<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_kue_license_devices', function (Blueprint $table) {
            $table->string('device_token_hash', 64)
                ->nullable()
                ->after('device_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('pos_kue_license_devices', function (Blueprint $table) {
            $table->dropColumn('device_token_hash');
        });
    }
};
