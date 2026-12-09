<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perusahaan_asuransi', function (Blueprint $table) {
            if (! Schema::hasColumn('perusahaan_asuransi', 'agen')) {
                $table->string('agen', 120)->nullable()->after('nama');
            }
        });

        // Link existing KBRU broker to Aswata by default
        $kbru = DB::table('agen_asuransi')->whereRaw('LOWER(nama) = ?', ['kbru'])->first();
        DB::table('perusahaan_asuransi')
            ->whereRaw('LOWER(nama) = ?', ['aswata'])
            ->update([
                'agen' => 'KBRU',
                'kontak' => DB::raw("COALESCE(NULLIF(kontak, ''), " . DB::getPdo()->quote($kbru->kontak ?? '021-5550199') . ')'),
            ]);
    }

    public function down(): void
    {
        Schema::table('perusahaan_asuransi', function (Blueprint $table) {
            if (Schema::hasColumn('perusahaan_asuransi', 'agen')) {
                $table->dropColumn('agen');
            }
        });
    }
};
