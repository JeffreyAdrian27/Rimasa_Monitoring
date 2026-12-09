<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $page = DB::table('pages')->where('key', 'master_asuransi')->first();
        if ($page) {
            DB::table('user_page_permissions')->where('page_id', $page->id)->delete();
            DB::table('pages')->where('id', $page->id)->delete();
        }
    }

    public function down(): void
    {
        //
    }
};
