<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('end_user_id')->constrained('end_users')->cascadeOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            // Proyek lahir dari quotation (Tahap 2). Tanpa FK: tabel quotations belum ada di Tahap 1.
            $table->unsignedBigInteger('quotation_id')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->text('progress_notes')->nullable();
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->date('tgl_jatuh_tempo_kontrak');
            $table->date('deadline_laporan');
            // On Progress | Completed
            $table->string('status_pekerjaan')->default('On Progress');
            $table->decimal('nilai_pekerjaan', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
