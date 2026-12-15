<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resign_settlements', function (Blueprint $table) {
            if (! Schema::hasColumn('resign_settlements', 'kurang_bayar_terbayar')) {
                $table->decimal('kurang_bayar_terbayar', 14, 2)->default(0)->after('kurang_bayar_crew');
            }
            if (! Schema::hasColumn('resign_settlements', 'pembayaran_langsung')) {
                $table->json('pembayaran_langsung')->nullable()->after('details');
            }
        });
    }

    public function down(): void
    {
        Schema::table('resign_settlements', function (Blueprint $table) {
            if (Schema::hasColumn('resign_settlements', 'pembayaran_langsung')) {
                $table->dropColumn('pembayaran_langsung');
            }
            if (Schema::hasColumn('resign_settlements', 'kurang_bayar_terbayar')) {
                $table->dropColumn('kurang_bayar_terbayar');
            }
        });
    }
};
