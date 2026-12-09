<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dokumen_armada') && Schema::hasColumn('dokumen_armada', 'untuk_spb')) {
            Schema::table('dokumen_armada', function (Blueprint $table) {
                $table->dropColumn('untuk_spb');
            });
        }

        if (Schema::hasTable('standar_dokumen') && Schema::hasColumn('standar_dokumen', 'untuk_spb')) {
            Schema::table('standar_dokumen', function (Blueprint $table) {
                $table->dropColumn('untuk_spb');
            });
        }
    }

    public function down(): void
    {
        //
    }
};
