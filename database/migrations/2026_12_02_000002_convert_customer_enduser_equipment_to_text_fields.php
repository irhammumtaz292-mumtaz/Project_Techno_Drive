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
            $table->string('customer_name')->default('')->after('judul');
            $table->string('end_user_name')->default('')->after('customer_name');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('customer_name')->default('')->after('name');
            $table->string('end_user_name')->default('')->after('customer_name');
            $table->text('alat_uji')->nullable()->after('description');
        });

        if (Schema::hasTable('customers') && Schema::hasTable('end_users')) {
            $customers = DB::table('customers')->pluck('name', 'id');
            $endUsers = DB::table('end_users')->pluck('name', 'id');

            foreach (DB::table('quotations')->select('id', 'customer_id', 'end_user_id')->get() as $q) {
                DB::table('quotations')->where('id', $q->id)->update([
                    'customer_name' => (string) ($customers[$q->customer_id] ?? '-'),
                    'end_user_name' => (string) ($endUsers[$q->end_user_id] ?? '-'),
                ]);
            }

            foreach (DB::table('projects')->select('id', 'customer_id', 'end_user_id')->get() as $p) {
                $alatText = null;
                if (Schema::hasTable('project_test_equipment') && Schema::hasTable('test_equipments')) {
                    $alatText = DB::table('project_test_equipment')
                        ->join('test_equipments', 'test_equipments.id', '=', 'project_test_equipment.test_equipment_id')
                        ->where('project_test_equipment.project_id', $p->id)
                        ->select('test_equipments.name', 'test_equipments.serial_number', 'project_test_equipment.qty')
                        ->get()
                        ->map(fn ($row) => "{$row->name} ({$row->serial_number}) - " . ($row->qty ?? 1) . ' unit')
                        ->implode(', ');
                }

                DB::table('projects')->where('id', $p->id)->update([
                    'customer_name' => (string) ($customers[$p->customer_id] ?? '-'),
                    'end_user_name' => (string) ($endUsers[$p->end_user_id] ?? '-'),
                    'alat_uji' => $alatText ?: null,
                ]);
            }
        }

        if (Schema::hasTable('test_equipments')) {
            $equipments = DB::table('test_equipments')->select('id', 'name', 'serial_number')->get()->keyBy('id');
            foreach (DB::table('quotation_versions')->select('id', 'snapshot')->get() as $ver) {
                $snapshot = json_decode((string) $ver->snapshot, true);
                if (! is_array($snapshot)) {
                    continue;
                }
                $rencana = $snapshot['rencana'] ?? [];
                if (empty($rencana['alat_uji']) && ! empty($rencana['equipment_ids'])) {
                    $qtys = $rencana['equipment_quantities'] ?? [];
                    $parts = [];
                    foreach ((array) $rencana['equipment_ids'] as $eqId) {
                        if ($eq = $equipments->get((int) $eqId)) {
                            $qty = $qtys[$eqId] ?? 1;
                            $parts[] = "{$eq->name} ({$eq->serial_number}) - {$qty} unit";
                        }
                    }
                    $snapshot['rencana']['alat_uji'] = implode(', ', $parts);
                    DB::table('quotation_versions')
                        ->where('id', $ver->id)
                        ->update(['snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE)]);
                }
            }
        }

        Schema::table('quotations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('end_user_id');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('end_user_id');
        });

        Schema::dropIfExists('project_test_equipment');
        Schema::dropIfExists('test_equipments');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('end_users');
    }

    public function down(): void
    {
        // One-way cleanup migration for master data removal.
    }
};
