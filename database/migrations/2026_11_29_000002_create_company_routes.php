<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->json('points');
            $table->timestamp('notify_since')->nullable();
            $table->timestamps();
        });
        Schema::create('company_route_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_route_id')->constrained()->cascadeOnDelete();
            $table->string('hazard_type', 12);
            $table->unsignedBigInteger('hazard_id');
            $table->timestamp('emailed_at')->nullable();
            $table->unique(['company_route_id', 'hazard_type', 'hazard_id'], 'company_route_unique_hazard');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_route_notices');
        Schema::dropIfExists('company_routes');
    }
};
