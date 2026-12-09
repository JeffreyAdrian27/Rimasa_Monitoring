<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proyek_status', function (Blueprint $table) {
            if (!Schema::hasColumn('proyek_status', 'uang_makan_darat')) {
                $table->decimal('uang_makan_darat', 12, 2)->default(0)->after('tunjangan_proyek');
            }
            if (!Schema::hasColumn('proyek_status', 'uang_makan_laut')) {
                $table->decimal('uang_makan_laut', 12, 2)->default(0)->after('uang_makan_darat');
            }
        });

        if (!Schema::hasTable('uang_makan_crew')) {
            Schema::create('uang_makan_crew', function (Blueprint $table) {
                $table->id();
                $table->foreignId('periode_cutoff_id')->constrained('periode_cutoff')->cascadeOnDelete();
                $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
                $table->foreignId('proyek_status_id')->constrained('proyek_status')->cascadeOnDelete();
                $table->string('jenis', 20); // 'darat' atau 'laut'
                $table->unsignedInteger('jumlah_hari')->default(1);
                $table->decimal('tarif', 12, 2)->default(0);
                $table->decimal('total', 14, 2)->default(0);
                $table->string('keterangan', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['periode_cutoff_id', 'crew_id']);
            });
        }

        // Register Uang Makan page idempotently without wiping existing data
        $now = now();
        $existingPage = DB::table('pages')->where('key', 'uang_makan')->first();
        if (!$existingPage) {
            $pageId = DB::table('pages')->insertGetId([
                'key' => 'uang_makan',
                'name' => 'Uang Makan',
                'group_name' => 'Master Tunjangan & Potongan',
                'route_path' => '/uang-makan',
                'sort_order' => 85,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Grant permissions to all existing admin users and users who already have master_tunjangan
            $adminIds = DB::table('users')->where('role_type', 'admin')->pluck('id')->all();
            foreach ($adminIds as $uid) {
                DB::table('user_page_permissions')->updateOrInsert(
                    ['user_id' => $uid, 'page_id' => $pageId],
                    [
                        'can_view' => true,
                        'can_create' => true,
                        'can_edit' => true,
                        'can_delete' => true,
                        'can_approve' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }

            $tunjanganPage = DB::table('pages')->where('key', 'master_tunjangan')->first();
            if ($tunjanganPage) {
                $nonAdminPerms = DB::table('user_page_permissions')
                    ->where('page_id', $tunjanganPage->id)
                    ->whereNotIn('user_id', $adminIds)
                    ->get();

                foreach ($nonAdminPerms as $perm) {
                    DB::table('user_page_permissions')->updateOrInsert(
                        ['user_id' => $perm->user_id, 'page_id' => $pageId],
                        [
                            'can_view' => (bool) $perm->can_view,
                            'can_create' => (bool) $perm->can_create,
                            'can_edit' => (bool) $perm->can_edit,
                            'can_delete' => (bool) $perm->can_delete,
                            'can_approve' => (bool) $perm->can_approve,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('uang_makan_crew');

        Schema::table('proyek_status', function (Blueprint $table) {
            if (Schema::hasColumn('proyek_status', 'uang_makan_laut')) {
                $table->dropColumn('uang_makan_laut');
            }
            if (Schema::hasColumn('proyek_status', 'uang_makan_darat')) {
                $table->dropColumn('uang_makan_darat');
            }
        });
    }
};
