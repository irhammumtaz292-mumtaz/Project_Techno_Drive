<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotation_versions', function (Blueprint $table) {
            $table->decimal('margin_percent', 12, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('quotation_versions', function (Blueprint $table) {
            $table->decimal('margin_percent', 6, 2)->default(0)->change();
        });
    }
};
