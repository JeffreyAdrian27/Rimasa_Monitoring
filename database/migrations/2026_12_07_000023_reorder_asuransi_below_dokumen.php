<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('pages')
            ->where('key', 'master_asuransi')
            ->update(['sort_order' => 17]);
    }

    public function down(): void
    {
        //
    }
};
