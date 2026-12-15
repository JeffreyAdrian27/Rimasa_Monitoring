<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polis_asuransi', function (Blueprint $table) {
            if (! Schema::hasColumn('polis_asuransi', 'cancelled_at')) {
                $table->date('cancelled_at')->nullable()->after('status_polis');
            }
            if (! Schema::hasColumn('polis_asuransi', 'alasan_batal')) {
                $table->string('alasan_batal', 255)->nullable()->after('cancelled_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('polis_asuransi', function (Blueprint $table) {
            if (Schema::hasColumn('polis_asuransi', 'alasan_batal')) {
                $table->dropColumn('alasan_batal');
            }
            if (Schema::hasColumn('polis_asuransi', 'cancelled_at')) {
                $table->dropColumn('cancelled_at');
            }
        });
    }
};
