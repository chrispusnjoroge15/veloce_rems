<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Westlands Heights"
            $table->string('address');
            $table->string('city');
            $table->string('type')->default('apartment'); // apartment, commercial, land
            $table->string('status')->default('active'); // active, under_maintenance
            $table->timestamps();
            $table->softDeletes(); // Never actually delete a property, just mark it deleted
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};