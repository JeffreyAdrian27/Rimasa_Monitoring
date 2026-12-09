<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('uang_makan_crew', function (Blueprint $table) {
            if (!Schema::hasColumn('uang_makan_crew', 'bulan')) {
                $table->string('bulan', 7)->nullable()->after('id'); // format YYYY-MM
            }
            $table->foreignId('periode_cutoff_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('uang_makan_crew', function (Blueprint $table) {
            if (Schema::hasColumn('uang_makan_crew', 'bulan')) {
                $table->dropColumn('bulan');
            }
        });
    }
};
