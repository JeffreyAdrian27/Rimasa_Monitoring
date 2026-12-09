<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('uang_makan_crew', function (Blueprint $table) {
            if (!Schema::hasColumn('uang_makan_crew', 'sub_periode')) {
                $table->string('sub_periode', 20)->default('full')->after('periode_cutoff_id');
            }
            if (!Schema::hasColumn('uang_makan_crew', 'tanggal_mulai')) {
                $table->date('tanggal_mulai')->nullable()->after('sub_periode');
            }
            if (!Schema::hasColumn('uang_makan_crew', 'tanggal_selesai')) {
                $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('uang_makan_crew', function (Blueprint $table) {
            foreach (['tanggal_selesai', 'tanggal_mulai', 'sub_periode'] as $col) {
                if (Schema::hasColumn('uang_makan_crew', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
