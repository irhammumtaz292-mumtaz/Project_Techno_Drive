<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('no_quotation')->unique();
            $table->string('judul');
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('end_user_id')->constrained('end_users')->restrictOnDelete();
            // scope | draft | menunggu_approval | deal | closed_lost | converted | expired
            $table->string('status')->default('scope');
            $table->date('valid_until');
            $table->decimal('total', 15, 2)->default(0);
            $table->text('lost_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
