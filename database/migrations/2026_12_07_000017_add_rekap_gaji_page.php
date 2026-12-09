<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $existing = DB::table('pages')->where('key', 'rekap_gaji')->first();
        if (!$existing) {
            $pageId = DB::table('pages')->insertGetId([
                'key' => 'rekap_gaji',
                'name' => 'Rekap Detail Gaji',
                'group_name' => 'Penggajian',
                'route_path' => '/penggajian/rekap',
                'sort_order' => 15,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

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

            $slipPage = DB::table('pages')->where('key', 'slip_gaji')->first();
            if ($slipPage) {
                $perms = DB::table('user_page_permissions')
                    ->where('page_id', $slipPage->id)
                    ->whereNotIn('user_id', $adminIds)
                    ->get();

                foreach ($perms as $perm) {
                    DB::table('user_page_permissions')->updateOrInsert(
                        ['user_id' => $perm->user_id, 'page_id' => $pageId],
                        [
                            'can_view' => (bool) $perm->can_view,
                            'can_create' => false,
                            'can_edit' => false,
                            'can_delete' => false,
                            'can_approve' => false,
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
        $page = DB::table('pages')->where('key', 'rekap_gaji')->first();
        if ($page) {
            DB::table('user_page_permissions')->where('page_id', $page->id)->delete();
            DB::table('pages')->where('id', $page->id)->delete();
        }
    }
};
