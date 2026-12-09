<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crews', function (Blueprint $table) {
            foreach (['jatah_cuti', 'jatah_cuti_extra', 'status_penempatan'] as $col) {
                if (Schema::hasColumn('crews', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('crews', function (Blueprint $table) {
            if (!Schema::hasColumn('crews', 'jatah_cuti')) {
                $table->unsignedSmallInteger('jatah_cuti')->default(12);
            }
            if (!Schema::hasColumn('crews', 'jatah_cuti_extra')) {
                $table->unsignedSmallInteger('jatah_cuti_extra')->default(0);
            }
            if (!Schema::hasColumn('crews', 'status_penempatan')) {
                $table->string('status_penempatan', 40)->default('rumah');
            }
        });
    }
};
