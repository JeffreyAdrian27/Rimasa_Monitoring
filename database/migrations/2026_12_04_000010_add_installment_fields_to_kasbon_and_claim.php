<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kasbon', function (Blueprint $table) {
            $table->unsignedSmallInteger('jumlah_cicilan')->default(1)->after('nominal');
            $table->unsignedSmallInteger('cicilan_terbayar')->default(0)->after('jumlah_cicilan');
            $table->decimal('nominal_per_bulan', 14, 2)->nullable()->after('cicilan_terbayar');
        });

        Schema::table('claim', function (Blueprint $table) {
            $table->unsignedSmallInteger('jumlah_cicilan')->default(1)->after('nominal');
            $table->unsignedSmallInteger('cicilan_terbayar')->default(0)->after('jumlah_cicilan');
            $table->decimal('nominal_per_bulan', 14, 2)->nullable()->after('cicilan_terbayar');
        });
    }

    public function down(): void
    {
        Schema::table('kasbon', function (Blueprint $table) {
            $table->dropColumn(['jumlah_cicilan', 'cicilan_terbayar', 'nominal_per_bulan']);
        });

        Schema::table('claim', function (Blueprint $table) {
            $table->dropColumn(['jumlah_cicilan', 'cicilan_terbayar', 'nominal_per_bulan']);
        });
    }
};
