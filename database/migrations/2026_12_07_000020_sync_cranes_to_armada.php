<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $crnId = DB::table('jenis_aset')->where('kode', 'CRN')->value('id');
        if (!$crnId) {
            $crnId = DB::table('jenis_aset')->insertGetId([
                'kode' => 'CRN',
                'nama' => 'Crane',
                'kategori' => 'crane',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $cranes = DB::table('aset_crane')->orderBy('id')->get();
        foreach ($cranes as $cr) {
            $kode = strtoupper(trim((string) $cr->no_lambung));
            if ($kode === '') {
                continue;
            }
            $nama = trim("CRANE {$cr->no_lambung} ({$cr->merk} {$cr->tipe})");

            if (!DB::table('armada')->where('kode', $kode)->exists()) {
                DB::table('armada')->insert([
                    'kode' => $kode,
                    'nama' => $nama,
                    'jenis_aset_id' => $crnId,
                    'kategori_dokumen' => null,
                    'is_active' => (bool) ($cr->is_active ?? true),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        //
    }
};
