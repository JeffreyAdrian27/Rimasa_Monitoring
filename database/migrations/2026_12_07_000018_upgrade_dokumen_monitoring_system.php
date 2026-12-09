<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Vessel Master fields on armada: kategori_dokumen & next_docking
        Schema::table('armada', function (Blueprint $table) {
            if (!Schema::hasColumn('armada', 'kategori_dokumen')) {
                $table->string('kategori_dokumen', 40)->nullable()->after('jenis_aset_id'); // tugboat, tongkang_kity_ii, tongkang_barge, anchor_boat
            }
            if (!Schema::hasColumn('armada', 'next_docking')) {
                $table->date('next_docking')->nullable()->after('lokasi_selesai');
            }
        });

        // 2. Mandatory certificate checklist template per vessel category (Tugboat 20, Tongkang Kity II 14, Tongkang/Barge 9)
        if (!Schema::hasTable('dokumen_wajib_template')) {
            Schema::create('dokumen_wajib_template', function (Blueprint $table) {
                $table->id();
                $table->string('kategori_dokumen', 40);
                $table->foreignId('jenis_dokumen_id')->constrained('jenis_dokumen')->cascadeOnDelete();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['kategori_dokumen', 'jenis_dokumen_id']);
            });
        }

        // 3. Extend dokumen_armada for versioning, permanent, annual endorse, parent inheritance, PO tracking & process workflow
        Schema::table('dokumen_armada', function (Blueprint $table) {
            if (!Schema::hasColumn('dokumen_armada', 'parent_id')) {
                $table->foreignId('parent_id')->nullable()->after('jenis_dokumen_id')->constrained('dokumen_armada')->nullOnDelete();
            }
            if (!Schema::hasColumn('dokumen_armada', 'versi')) {
                $table->string('versi', 20)->default('1')->after('parent_id');
            }
            if (!Schema::hasColumn('dokumen_armada', 'is_active_version')) {
                $table->boolean('is_active_version')->default(true)->after('versi');
            }
            if (!Schema::hasColumn('dokumen_armada', 'is_permanen')) {
                $table->boolean('is_permanen')->default(false)->after('berlaku_off');
            }
            if (!Schema::hasColumn('dokumen_armada', 'ikut_dokumen_induk')) {
                $table->boolean('ikut_dokumen_induk')->default(false)->after('is_permanen');
            }
            if (!Schema::hasColumn('dokumen_armada', 'tgl_endorse')) {
                $table->date('tgl_endorse')->nullable()->after('ikut_dokumen_induk');
            }
            if (!Schema::hasColumn('dokumen_armada', 'penerbit')) {
                $table->string('penerbit', 200)->nullable()->after('no_dokumen');
            }
            if (!Schema::hasColumn('dokumen_armada', 'no_po')) {
                $table->string('no_po', 80)->nullable()->after('agen_pengurus');
            }
            if (!Schema::hasColumn('dokumen_armada', 'status_proses')) {
                $table->string('status_proses', 40)->default('terbit_permanen')->after('no_po');
            }
            if (!Schema::hasColumn('dokumen_armada', 'keterangan')) {
                $table->string('keterangan', 255)->nullable()->after('status_proses');
            }
        });

        // 4. Seed mandatory certificate master list from LIST DOCUMENT SERTIFIKAT KAPAL YANG WAJIB.xlsx
        $now = now();
        $tbId = DB::table('jenis_aset')->where('kode', 'TB')->value('id');
        $tkId = DB::table('jenis_aset')->where('kode', 'TK')->value('id');

        $certDefs = [
            ['nama' => 'Pas Besar / Surat Laut', 'cats' => ['tugboat', 'tongkang_kity_ii', 'tongkang_barge']],
            ['nama' => 'Surat Ukur', 'cats' => ['tugboat', 'tongkang_kity_ii', 'tongkang_barge']],
            ['nama' => 'Sertifikat Internasional Garis Muat (Loadline)', 'cats' => ['tugboat', 'tongkang_kity_ii', 'tongkang_barge']],
            ['nama' => 'Safe Manning', 'cats' => ['tugboat']],
            ['nama' => 'Sertifikat Keselamatan Konstruksi Kapal Barang', 'cats' => ['tugboat', 'tongkang_kity_ii', 'tongkang_barge']],
            ['nama' => 'Sertifikat Keselamatan Perlengkapan Kapal Barang', 'cats' => ['tugboat', 'tongkang_kity_ii']],
            ['nama' => 'Sertifikat Keselamatan Radio Kapal Barang', 'cats' => ['tugboat']],
            ['nama' => 'Sertifikat Nasional Sistem Anti Teritip', 'cats' => ['tugboat', 'tongkang_kity_ii', 'tongkang_barge']],
            ['nama' => 'Sertifikat Nasional Pencegahan Pencemaran Kapal (SNPP)', 'cats' => ['tugboat']],
            ['nama' => 'Sertifikat Klasifikasi Lambung (BKI)', 'cats' => ['tugboat', 'tongkang_kity_ii', 'tongkang_barge']],
            ['nama' => 'Sertifikat Klasifikasi Mesin (BKI)', 'cats' => ['tugboat']],
            ['nama' => 'Sertifikat Bebas Tindakan Pengendalian Sanitasi (SSCEC Karantina)', 'cats' => ['tugboat', 'tongkang_kity_ii', 'tongkang_barge']],
            ['nama' => 'P3K (Karantina)', 'cats' => ['tugboat', 'tongkang_kity_ii']],
            ['nama' => 'Sertifikat Surat Izin Stasiun Radio (ISR)', 'cats' => ['tugboat']],
            ['nama' => 'Sertifikat Nasional Dana Jaminan Ganti Rugi Penyingkiran Kerangka Kapal', 'cats' => ['tugboat', 'tongkang_kity_ii', 'tongkang_barge']],
            ['nama' => 'Sertifikat Nasional Dana Jaminan Ganti Rugi Pencemaran Minyak Bahan Bakar', 'cats' => ['tugboat']],
            ['nama' => 'Sertifikat Inflatable Liferaft', 'cats' => ['tugboat', 'tongkang_kity_ii']],
            ['nama' => 'Sertifikat Fire Extinguishers', 'cats' => ['tugboat', 'tongkang_kity_ii']],
            ['nama' => 'Sertifikat Hydro Release Unit (HRU)', 'cats' => ['tugboat', 'tongkang_kity_ii']],
            ['nama' => 'Rencana Pola Trayek (RPT)', 'cats' => ['tugboat', 'tongkang_kity_ii', 'tongkang_barge']],
        ];

        foreach ($certDefs as $idx => $def) {
            $existingJd = DB::table('jenis_dokumen')->where('nama', $def['nama'])->first();
            if ($existingJd) {
                $jdId = $existingJd->id;
            } else {
                $jdId = DB::table('jenis_dokumen')->insertGetId([
                    'nama' => $def['nama'],
                    'keterangan' => 'Sertifikat wajib kapal',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach ($def['cats'] as $cat) {
                DB::table('dokumen_wajib_template')->updateOrInsert(
                    ['kategori_dokumen' => $cat, 'jenis_dokumen_id' => $jdId],
                    ['sort_order' => $idx + 1, 'created_at' => $now, 'updated_at' => $now]
                );
            }
        }

        // Backfill kategori_dokumen on existing armada based on jenis_aset
        if ($tbId) {
            DB::table('armada')->where('jenis_aset_id', $tbId)->whereNull('kategori_dokumen')->update(['kategori_dokumen' => 'tugboat']);
        }
        if ($tkId) {
            DB::table('armada')->where('jenis_aset_id', $tkId)->whereNull('kategori_dokumen')->update(['kategori_dokumen' => 'tongkang_barge']);
        }

        // Seed actual vessels from MASTER LIST DOKUMEN KAPAL (SERVER).xlsx idempotently (never overwrites existing)
        if ($tbId || $tkId) {
            $vesselSeeds = [
                ['kode' => 'KITY-II', 'nama' => 'TK KITY II', 'jenis_aset_id' => $tkId ?? $tbId, 'kategori_dokumen' => 'tongkang_kity_ii', 'next_docking' => null],
                ['kode' => 'TAKACHI', 'nama' => 'TB TAKACHI', 'jenis_aset_id' => $tbId ?? $tkId, 'kategori_dokumen' => 'tugboat', 'next_docking' => '2027-12-21'],
                ['kode' => 'PERKASA-II', 'nama' => 'AB PERKASA - II', 'jenis_aset_id' => $tbId ?? $tkId, 'kategori_dokumen' => 'tugboat', 'next_docking' => '2026-11-30'],
                ['kode' => 'PERSADA-2710', 'nama' => 'TK PERSADA 2710', 'jenis_aset_id' => $tkId ?? $tbId, 'kategori_dokumen' => 'tongkang_barge', 'next_docking' => '2027-05-31'],
                ['kode' => 'PERSADA-2711', 'nama' => 'TK PERSADA 2711', 'jenis_aset_id' => $tkId ?? $tbId, 'kategori_dokumen' => 'tongkang_barge', 'next_docking' => '2028-05-31'],
                ['kode' => 'PERSADA-2799', 'nama' => 'TK PERSADA 2799', 'jenis_aset_id' => $tkId ?? $tbId, 'kategori_dokumen' => 'tongkang_barge', 'next_docking' => '2028-10-31'],
                ['kode' => 'MWT-09', 'nama' => 'TB MWT 09', 'jenis_aset_id' => $tbId ?? $tkId, 'kategori_dokumen' => 'tugboat', 'next_docking' => '2029-04-30'],
            ];

            foreach ($vesselSeeds as $v) {
                if (!DB::table('armada')->where('kode', $v['kode'])->exists()) {
                    DB::table('armada')->insert([
                        'kode' => $v['kode'],
                        'nama' => $v['nama'],
                        'jenis_aset_id' => $v['jenis_aset_id'],
                        'kategori_dokumen' => $v['kategori_dokumen'],
                        'next_docking' => $v['next_docking'],
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_wajib_template');

        Schema::table('dokumen_armada', function (Blueprint $table) {
            foreach (['keterangan', 'status_proses', 'no_po', 'penerbit', 'tgl_endorse', 'ikut_dokumen_induk', 'is_permanen', 'is_active_version', 'versi'] as $col) {
                if (Schema::hasColumn('dokumen_armada', $col)) {
                    $table->dropColumn($col);
                }
            }
            if (Schema::hasColumn('dokumen_armada', 'parent_id')) {
                $table->dropConstrainedForeignId('parent_id');
            }
        });

        Schema::table('armada', function (Blueprint $table) {
            foreach (['next_docking', 'kategori_dokumen'] as $col) {
                if (Schema::hasColumn('armada', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
