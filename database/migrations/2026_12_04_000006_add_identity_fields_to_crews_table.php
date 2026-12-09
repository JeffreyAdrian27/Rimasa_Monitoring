<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crews', function (Blueprint $table) {
            $table->string('nik', 40)->nullable()->unique()->after('id');
            $table->string('nama_bank', 80)->nullable()->after('jabatan_id');
            $table->string('no_rekening', 60)->nullable()->after('nama_bank');
            $table->string('nama_pemilik_rekening', 120)->nullable()->after('no_rekening');
        });
    }

    public function down(): void
    {
        Schema::table('crews', function (Blueprint $table) {
            $table->dropColumn(['nik', 'nama_bank', 'no_rekening', 'nama_pemilik_rekening']);
        });
    }
};
