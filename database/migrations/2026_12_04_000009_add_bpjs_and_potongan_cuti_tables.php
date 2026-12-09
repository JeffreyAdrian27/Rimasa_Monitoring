<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crews', function (Blueprint $table) {
            $table->decimal('bpjs_tk', 14, 2)->default(0)->after('nama_pemilik_rekening');
            $table->decimal('bpjs_kes', 14, 2)->default(0)->after('bpjs_tk');
        });

        Schema::create('potongan_cuti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
            $table->date('tanggal');
            $table->decimal('nominal', 14, 2);
            $table->string('keterangan')->nullable();
            $table->foreignId('periode_cutoff_id')->nullable()->constrained('periode_cutoff')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('potongan_cuti');

        Schema::table('crews', function (Blueprint $table) {
            $table->dropColumn(['bpjs_tk', 'bpjs_kes']);
        });
    }
};
