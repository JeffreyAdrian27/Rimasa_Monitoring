<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('polis_asuransi', function (Blueprint $table) {
            if (! Schema::hasColumn('polis_asuransi', 'shared_armada_ids')) {
                $table->json('shared_armada_ids')->nullable()->after('share_sejenis');
            }
        });
    }

    public function down(): void
    {
        Schema::table('polis_asuransi', function (Blueprint $table) {
            if (Schema::hasColumn('polis_asuransi', 'shared_armada_ids')) {
                $table->dropColumn('shared_armada_ids');
            }
        });
    }
};
