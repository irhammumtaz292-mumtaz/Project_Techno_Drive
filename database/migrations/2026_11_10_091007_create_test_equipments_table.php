<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_equipments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('brand_model')->nullable();
            $table->unsignedInteger('unit_count')->default(1);
            $table->string('serial_number')->unique();
            // Tersedia | Sedang Dipinjam | Sedang dipakai | Perbaikan | Kalibrasi
            $table->string('status')->default('Tersedia');
            $table->date('calibration_expiry')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_equipments');
    }
};
