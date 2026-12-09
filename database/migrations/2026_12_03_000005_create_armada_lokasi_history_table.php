<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('armada', function (Blueprint $table) {
            $table->date('lokasi_mulai')->nullable()->after('lokasi');
            $table->date('lokasi_selesai')->nullable()->after('lokasi_mulai');
        });

        Schema::create('armada_lokasi_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('armada_id')->constrained('armada')->cascadeOnDelete();
            $table->string('lokasi', 120);
            $table->date('tanggal_mulai')->index();
            $table->date('tanggal_selesai')->nullable();
            $table->string('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('armada_lokasi_history');

        Schema::table('armada', function (Blueprint $table) {
            $table->dropColumn(['lokasi_mulai', 'lokasi_selesai']);
        });
    }
};
