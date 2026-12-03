<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->string('perihal', 20)->default('QTD')->after('no_quotation');
            $table->string('company_code', 50)->default('')->after('perihal');
            $table->string('initial_code', 50)->default('')->after('company_code');
            $table->date('tanggal_surat')->nullable()->after('initial_code');
            $table->foreignId('sales_id')->nullable()->after('customer_name')->constrained('users')->nullOnDelete();
            $table->string('sales_name')->default('')->after('sales_id');
            $table->text('keterangan')->nullable()->after('end_user_name');
            $table->string('judul')->nullable()->change();
            $table->date('valid_until')->nullable()->change();
        });

        $users = DB::table('users')->pluck('name', 'id');
        foreach (DB::table('quotations')->select('id', 'created_by', 'created_at', 'tanggal_surat', 'sales_id', 'sales_name')->get() as $q) {
            $salesId = $q->sales_id ?? $q->created_by;
            DB::table('quotations')->where('id', $q->id)->update([
                'tanggal_surat' => $q->tanggal_surat ?? ($q->created_at ? substr((string) $q->created_at, 0, 10) : now()->toDateString()),
                'sales_id' => $salesId,
                'sales_name' => $q->sales_name ?: (string) ($users[$salesId] ?? ''),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sales_id');
            $table->dropColumn([
                'perihal',
                'company_code',
                'initial_code',
                'tanggal_surat',
                'sales_name',
                'keterangan',
            ]);
        });
    }
};
