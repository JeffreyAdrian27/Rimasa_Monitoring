<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dokumen_template_kategori')) {
            Schema::create('dokumen_template_kategori', function (Blueprint $table) {
                $table->id();
                $table->string('key', 60)->unique();
                $table->string('nama', 120);
                $table->timestamps();
            });
        }

        $now = now();
        $defaults = [
            ['key' => 'tugboat', 'nama' => 'Tugboat'],
            ['key' => 'tongkang_kity_ii', 'nama' => 'Tongkang Kity II'],
            ['key' => 'tongkang_barge', 'nama' => 'Tongkang / Barge'],
            ['key' => 'anchor_boat', 'nama' => 'Anchor Boat'],
        ];

        foreach ($defaults as $d) {
            DB::table('dokumen_template_kategori')->updateOrInsert(
                ['key' => $d['key']],
                ['nama' => $d['nama'], 'created_at' => $now, 'updated_at' => $now]
            );
        }

        // Copy tugboat template items to anchor_boat if anchor_boat has none yet
        $hasAb = DB::table('dokumen_wajib_template')->where('kategori_dokumen', 'anchor_boat')->exists();
        if (!$hasAb) {
            $tbRows = DB::table('dokumen_wajib_template')->where('kategori_dokumen', 'tugboat')->get();
            foreach ($tbRows as $r) {
                DB::table('dokumen_wajib_template')->updateOrInsert(
                    ['kategori_dokumen' => 'anchor_boat', 'jenis_dokumen_id' => $r->jenis_dokumen_id],
                    ['sort_order' => $r->sort_order, 'created_at' => $now, 'updated_at' => $now]
                );
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_template_kategori');
    }
};
