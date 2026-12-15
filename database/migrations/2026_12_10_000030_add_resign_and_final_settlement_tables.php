<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crews', function (Blueprint $table) {
            if (! Schema::hasColumn('crews', 'tgl_resign')) {
                $table->date('tgl_resign')->nullable()->after('tgl_hired');
            }
            if (! Schema::hasColumn('crews', 'catatan_resign')) {
                $table->string('catatan_resign', 255)->nullable()->after('tgl_resign');
            }
        });

        if (! Schema::hasTable('resign_settlements')) {
            Schema::create('resign_settlements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
                $table->date('tanggal_resign');
                $table->date('periode_mulai');
                $table->date('periode_selesai');
                $table->unsignedSmallInteger('hari_kerja')->default(0);
                $table->decimal('total_pendapatan', 14, 2)->default(0);
                $table->decimal('total_pengurang', 14, 2)->default(0);
                $table->decimal('gaji_bersih', 14, 2)->default(0);
                $table->decimal('kurang_bayar_crew', 14, 2)->default(0);
                $table->string('status', 20)->default('draft'); // draft | settled
                $table->text('catatan')->nullable();
                $table->json('details')->nullable();
                $table->timestamp('settled_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Register submenu 'Final Settlement (Resign)' under Penggajian & copy permissions from slip_gaji
        $existingPage = DB::table('pages')->where('key', 'resign_settlement')->first();
        $pageId = $existingPage?->id;
        if (! $pageId) {
            $pageId = DB::table('pages')->insertGetId([
                'key' => 'resign_settlement',
                'name' => 'Final Settlement (Resign)',
                'group_name' => 'Penggajian',
                'route_path' => '/penggajian/resign',
                'sort_order' => 16,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $slipPage = DB::table('pages')->where('key', 'slip_gaji')->first();
        if ($slipPage && Schema::hasTable('user_page_permissions')) {
            $perms = DB::table('user_page_permissions')->where('page_id', $slipPage->id)->get();
            foreach ($perms as $p) {
                DB::table('user_page_permissions')->updateOrInsert(
                    ['user_id' => $p->user_id, 'page_id' => $pageId],
                    [
                        'can_view' => $p->can_view,
                        'can_create' => $p->can_create,
                        'can_edit' => $p->can_edit,
                        'can_delete' => $p->can_delete,
                        'can_approve' => $p->can_approve,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        $page = DB::table('pages')->where('key', 'resign_settlement')->first();
        if ($page) {
            if (Schema::hasTable('user_page_permissions')) {
                DB::table('user_page_permissions')->where('page_id', $page->id)->delete();
            }
            DB::table('pages')->where('id', $page->id)->delete();
        }

        Schema::dropIfExists('resign_settlements');

        Schema::table('crews', function (Blueprint $table) {
            if (Schema::hasColumn('crews', 'catatan_resign')) {
                $table->dropColumn('catatan_resign');
            }
            if (Schema::hasColumn('crews', 'tgl_resign')) {
                $table->dropColumn('tgl_resign');
            }
        });
    }
};
