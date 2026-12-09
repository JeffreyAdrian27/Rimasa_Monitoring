<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add optional Crane profile columns to unified armada table
        Schema::table('armada', function (Blueprint $table) {
            if (! Schema::hasColumn('armada', 'merk')) {
                $table->string('merk', 100)->nullable()->after('nama');
            }
            if (! Schema::hasColumn('armada', 'tipe_unit')) {
                $table->string('tipe_unit', 100)->nullable()->after('merk');
            }
            if (! Schema::hasColumn('armada', 'serial_number')) {
                $table->string('serial_number', 100)->nullable()->after('tipe_unit');
            }
            if (! Schema::hasColumn('armada', 'no_lambung_sejenis')) {
                $table->string('no_lambung_sejenis', 255)->nullable()->after('serial_number');
            }
        });

        // Copy existing aset_crane metadata into unified armada rows
        if (Schema::hasTable('aset_crane')) {
            foreach (DB::table('aset_crane')->get() as $crane) {
                DB::table('armada')
                    ->where('kode', $crane->no_lambung)
                    ->update([
                        'merk' => $crane->merk,
                        'tipe_unit' => $crane->tipe,
                        'serial_number' => $crane->serial_number,
                        'no_lambung_sejenis' => $crane->no_lambung_sejenis,
                    ]);
            }
        }

        // 2. Add PIC & kontak columns to perusahaan_asuransi and agen_asuransi
        Schema::table('perusahaan_asuransi', function (Blueprint $table) {
            if (! Schema::hasColumn('perusahaan_asuransi', 'pic_nama')) {
                $table->string('pic_nama', 120)->nullable()->after('nama');
            }
            if (! Schema::hasColumn('perusahaan_asuransi', 'kontak')) {
                $table->string('kontak', 120)->nullable()->after('pic_nama');
            }
        });

        Schema::table('agen_asuransi', function (Blueprint $table) {
            if (! Schema::hasColumn('agen_asuransi', 'pic_nama')) {
                $table->string('pic_nama', 120)->nullable()->after('nama');
            }
        });

        // 3. Upgrade polis_asuransi for unified armada_id, renewal history, premi, not_covered & crane sharing
        Schema::table('polis_asuransi', function (Blueprint $table) {
            if (! Schema::hasColumn('polis_asuransi', 'armada_id')) {
                $table->foreignId('armada_id')->nullable()->after('id')->constrained('armada')->nullOnDelete();
            }
            if (! Schema::hasColumn('polis_asuransi', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable()->after('armada_id');
            }
            if (! Schema::hasColumn('polis_asuransi', 'is_active_version')) {
                $table->boolean('is_active_version')->default(true)->after('parent_id');
            }
            if (! Schema::hasColumn('polis_asuransi', 'status_polis')) {
                $table->string('status_polis', 30)->default('aktif')->after('is_active_version');
            }
            if (! Schema::hasColumn('polis_asuransi', 'nilai_premi')) {
                $table->decimal('nilai_premi', 15, 2)->default(0)->after('nilai_pertanggungan');
            }
            if (! Schema::hasColumn('polis_asuransi', 'share_sejenis')) {
                $table->boolean('share_sejenis')->default(false)->after('berlaku_off');
            }
            if (! Schema::hasColumn('polis_asuransi', 'keterangan')) {
                $table->string('keterangan', 255)->nullable()->after('share_sejenis');
            }
        });

        Schema::table('polis_asuransi', function (Blueprint $table) {
            $table->date('berlaku_on')->nullable()->change();
            $table->date('berlaku_off')->nullable()->change();
            $table->foreignId('perusahaan_asuransi_id')->nullable()->change();
            $table->foreignId('agen_asuransi_id')->nullable()->change();
        });

        // Backfill armada_id on existing polis_asuransi rows
        $armadaByKode = DB::table('armada')->pluck('id', 'kode');
        $cranesById = Schema::hasTable('aset_crane') ? DB::table('aset_crane')->get()->keyBy('id') : collect();
        foreach (DB::table('polis_asuransi')->whereNull('armada_id')->get() as $p) {
            $targetArmadaId = null;
            if ($p->aset_type === 'kapal') {
                $targetArmadaId = $p->aset_id;
            } elseif ($p->aset_type === 'crane') {
                $cr = $cranesById->get($p->aset_id);
                if ($cr && isset($armadaByKode[$cr->no_lambung])) {
                    $targetArmadaId = $armadaByKode[$cr->no_lambung];
                }
            }
            if ($targetArmadaId) {
                DB::table('polis_asuransi')->where('id', $p->id)->update([
                    'armada_id' => $targetArmadaId,
                    'share_sejenis' => $p->aset_type === 'crane' && ! empty($cranesById->get($p->aset_id)?->no_lambung_sejenis),
                ]);
            }
        }

        // 4. Create klaim_asuransi table (Log Kejadian & Klaim)
        if (! Schema::hasTable('klaim_asuransi')) {
            Schema::create('klaim_asuransi', function (Blueprint $table) {
                $table->id();
                $table->foreignId('armada_id')->constrained('armada')->cascadeOnDelete();
                $table->foreignId('polis_asuransi_id')->nullable()->constrained('polis_asuransi')->nullOnDelete();
                $table->foreignId('agen_asuransi_id')->nullable()->constrained('agen_asuransi')->nullOnDelete();
                $table->date('tanggal_kejadian');
                $table->string('no_laporan', 100)->nullable();
                $table->text('deskripsi_kejadian');
                $table->decimal('estimasi_klaim', 15, 2)->default(0);
                $table->decimal('nilai_disetujui', 15, 2)->default(0);
                $table->string('status_klaim', 30)->default('dilaporkan');
                $table->string('keterangan', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 5. Ensure master_asuransi page exists in pages table for sidebar & access control
        $now = now();
        $exists = DB::table('pages')->where('key', 'master_asuransi')->first();
        if (! $exists) {
            DB::table('pages')->insert([
                'key' => 'master_asuransi',
                'name' => 'Asuransi Armada',
                'group_name' => 'Asuransi',
                'route_path' => '/asuransi',
                'sort_order' => 17,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        //
    }
};
