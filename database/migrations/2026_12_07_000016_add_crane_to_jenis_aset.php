<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('jenis_aset')->updateOrInsert(
            ['kode' => 'CRN'],
            [
                'nama' => 'Crane',
                'kategori' => 'crane',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }

    public function down(): void
    {
        DB::table('jenis_aset')->where('kode', 'CRN')->delete();
    }
};
