<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            if (! Schema::hasColumn('jabatan', 'kategori_cuti')) {
                $table->string('kategori_cuti', 10)->default('B')->after('nama');
            }
            if (! Schema::hasColumn('jabatan', 'extra_cuti_hari')) {
                $table->unsignedTinyInteger('extra_cuti_hari')->default(0)->after('kategori_cuti');
            }
        });
    }

    public function down(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            if (Schema::hasColumn('jabatan', 'extra_cuti_hari')) {
                $table->dropColumn('extra_cuti_hari');
            }
            if (Schema::hasColumn('jabatan', 'kategori_cuti')) {
                $table->dropColumn('kategori_cuti');
            }
        });
    }
};
