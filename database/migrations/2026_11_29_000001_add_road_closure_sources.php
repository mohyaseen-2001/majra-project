<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('road_closures', function (Blueprint $table) {
            $table->string('source_name', 160)->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->timestamp('source_verified_at')->nullable();
            $table->string('vehicle_restrictions', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('road_closures', fn (Blueprint $table) => $table->dropColumn([
            'source_name', 'source_url', 'source_verified_at', 'vehicle_restrictions',
        ]));
    }
};
