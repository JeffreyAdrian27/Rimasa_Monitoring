<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_aset', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique(); // TB, TK, CRANE
            $table->string('nama');
            $table->string('kategori', 20)->default('kapal'); // kapal, crane
            $table->timestamps();
        });

        Schema::create('armada', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique(); // asp23, asp25, mwt06, tk2711
            $table->string('nama');
            $table->foreignId('jenis_aset_id')->constrained('jenis_aset');
            $table->string('lokasi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('jabatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        Schema::create('proyek_status', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('kategori', 20)->default('proyek'); // proyek, status
            $table->decimal('tunjangan_proyek', 14, 2)->default(0);
            $table->decimal('premi_laut', 14, 2)->default(0);
            $table->decimal('uang_makan', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crews', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->foreignId('jabatan_id')->constrained('jabatan');
            $table->string('pin_hash')->nullable();
            $table->text('gaji_pokok_encrypted')->nullable();
            $table->date('tgl_hired')->nullable();
            $table->unsignedSmallInteger('jatah_cuti')->default(12);
            $table->unsignedSmallInteger('jatah_cuti_extra')->default(0);
            $table->foreignId('armada_id')->nullable()->constrained('armada')->nullOnDelete();
            $table->foreignId('proyek_status_id')->nullable()->constrained('proyek_status')->nullOnDelete();
            $table->string('status_penempatan', 40)->default('rumah'); // not_recruited, rumah, ho, armada
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('periode_cutoff', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status', 20)->default('open'); // open, closed
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('absensi_harian', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
            $table->foreignId('armada_id')->nullable()->constrained('armada')->nullOnDelete();
            $table->foreignId('proyek_status_id')->nullable()->constrained('proyek_status')->nullOnDelete();
            $table->string('lokasi')->nullable();
            $table->string('status_kehadiran', 30)->default('hadir'); // hadir, alfa, cuti, mutasi_out, mutasi_in, rumah, ho
            $table->boolean('is_approved')->default(false);
            $table->foreignId('input_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['tanggal', 'crew_id']);
        });

        Schema::create('mutasi_crew', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
            $table->foreignId('dari_armada_id')->nullable()->constrained('armada')->nullOnDelete();
            $table->foreignId('ke_armada_id')->nullable()->constrained('armada')->nullOnDelete();
            $table->foreignId('proyek_status_id')->nullable()->constrained('proyek_status')->nullOnDelete();
            $table->date('tanggal_efektif');
            $table->string('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('kasbon', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
            $table->date('tanggal');
            $table->decimal('nominal', 14, 2);
            $table->string('keterangan')->nullable();
            $table->foreignId('periode_cutoff_id')->nullable()->constrained('periode_cutoff')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cicilan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
            $table->decimal('total_pinjaman', 14, 2);
            $table->decimal('nominal_per_periode', 14, 2);
            $table->decimal('sisa_pinjaman', 14, 2);
            $table->string('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('claim', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
            $table->date('tanggal');
            $table->decimal('nominal', 14, 2);
            $table->string('keterangan')->nullable();
            $table->foreignId('periode_cutoff_id')->nullable()->constrained('periode_cutoff')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('slip_gaji', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_cutoff_id')->constrained('periode_cutoff')->cascadeOnDelete();
            $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
            $table->decimal('total_pendapatan', 14, 2)->default(0);
            $table->decimal('total_pengurang', 14, 2)->default(0);
            $table->decimal('gaji_bersih', 14, 2)->default(0);
            $table->string('status', 20)->default('draft'); // draft, final
            $table->timestamps();

            $table->unique(['periode_cutoff_id', 'crew_id']);
        });

        Schema::create('slip_gaji_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('slip_gaji_id')->constrained('slip_gaji')->cascadeOnDelete();
            $table->string('jenis', 20); // pendapatan, pengurang
            $table->string('komponen');
            $table->decimal('nominal', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slip_gaji_detail');
        Schema::dropIfExists('slip_gaji');
        Schema::dropIfExists('claim');
        Schema::dropIfExists('cicilan');
        Schema::dropIfExists('kasbon');
        Schema::dropIfExists('mutasi_crew');
        Schema::dropIfExists('absensi_harian');
        Schema::dropIfExists('periode_cutoff');
        Schema::dropIfExists('crews');
        Schema::dropIfExists('proyek_status');
        Schema::dropIfExists('jabatan');
        Schema::dropIfExists('armada');
        Schema::dropIfExists('jenis_aset');
    }
};
