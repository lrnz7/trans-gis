<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelurahans', function (Blueprint $table) {
            $table->id();
            $table->string('bps_code')->unique();
            $table->string('kecamatan');
            $table->string('kelurahan');
            $table->unsignedInteger('population');
            $table->decimal('area_km2', 10, 4);
            $table->longText('geometry_geojson');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelurahans');
    }
};
