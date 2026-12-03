<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transit_corridors', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('corridor_type');
            $table->longText('geometry_geojson');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transit_corridors');
    }
};
