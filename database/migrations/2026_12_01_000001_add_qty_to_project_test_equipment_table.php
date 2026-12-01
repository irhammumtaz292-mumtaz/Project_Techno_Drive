<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_test_equipment', function (Blueprint $table) {
            $table->unsignedInteger('qty')->default(1)->after('test_equipment_id');
        });
    }

    public function down(): void
    {
        Schema::table('project_test_equipment', function (Blueprint $table) {
            $table->dropColumn('qty');
        });
    }
};
