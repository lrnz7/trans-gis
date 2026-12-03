<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transit_hubs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('transit_mode');
            $table->string('corridor_name')->nullable();
            $table->string('stop_type');
            $table->boolean('is_cross_border')->default(false);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transit_hubs');
    }
};
