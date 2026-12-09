<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('standar_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_aset_id')->constrained('jenis_aset')->cascadeOnDelete();
            $table->foreignId('jenis_dokumen_id')->constrained('jenis_dokumen')->cascadeOnDelete();
            $table->boolean('untuk_spb')->default(false);
            $table->timestamps();

            $table->unique(['jenis_aset_id', 'jenis_dokumen_id']);
        });

        Schema::create('dokumen_armada', function (Blueprint $table) {
            $table->id();
            $table->foreignId('armada_id')->constrained('armada')->cascadeOnDelete();
            $table->foreignId('jenis_dokumen_id')->constrained('jenis_dokumen')->cascadeOnDelete();
            $table->string('no_dokumen')->nullable();
            $table->date('berlaku_on')->nullable();
            $table->date('berlaku_off')->nullable()->index();
            $table->string('agen_pengurus')->nullable();
            $table->decimal('biaya_terakhir', 14, 2)->default(0);
            $table->boolean('untuk_spb')->default(false);
            $table->string('file_path')->nullable();
            $table->string('file_original_name')->nullable();
            $table->timestamps();
        });

        Schema::create('dokumen_riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_armada_id')->constrained('dokumen_armada')->cascadeOnDelete();
            $table->string('no_dokumen')->nullable();
            $table->date('berlaku_on')->nullable();
            $table->date('berlaku_off')->nullable();
            $table->string('agen_pengurus')->nullable();
            $table->decimal('biaya', 14, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('jenis_asuransi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique(); // CPM, MARINE, WOB, MHL, PNI
            $table->string('nama');
            $table->string('kategori_aset', 20); // crane, kapal
            $table->timestamps();
        });

        Schema::create('perusahaan_asuransi', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        Schema::create('agen_asuransi', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('kontak')->nullable();
            $table->timestamps();
        });

        Schema::create('aset_crane', function (Blueprint $table) {
            $table->id();
            $table->string('merk');
            $table->string('tipe');
            $table->string('no_lambung', 30)->unique(); // K19, K25, K27, K28
            $table->string('serial_number')->nullable();
            $table->string('no_lambung_sejenis')->nullable(); // K20-K24
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('polis_asuransi', function (Blueprint $table) {
            $table->id();
            $table->string('aset_type', 20)->index(); // kapal, crane
            $table->unsignedBigInteger('aset_id')->index();
            $table->foreignId('jenis_asuransi_id')->constrained('jenis_asuransi');
            $table->foreignId('perusahaan_asuransi_id')->constrained('perusahaan_asuransi');
            $table->foreignId('agen_asuransi_id')->nullable()->constrained('agen_asuransi')->nullOnDelete();
            $table->string('no_polis')->nullable();
            $table->decimal('nilai_pertanggungan', 16, 2)->default(0);
            $table->date('berlaku_on');
            $table->date('berlaku_off')->index();
            $table->string('file_path')->nullable();
            $table->string('file_original_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('polis_asuransi');
        Schema::dropIfExists('aset_crane');
        Schema::dropIfExists('agen_asuransi');
        Schema::dropIfExists('perusahaan_asuransi');
        Schema::dropIfExists('jenis_asuransi');
        Schema::dropIfExists('dokumen_riwayat');
        Schema::dropIfExists('dokumen_armada');
        Schema::dropIfExists('standar_dokumen');
        Schema::dropIfExists('jenis_dokumen');
    }
};
