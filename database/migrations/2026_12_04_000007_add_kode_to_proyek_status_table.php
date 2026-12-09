<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proyek_status', function (Blueprint $table) {
            $table->string('kode', 10)->nullable()->unique()->after('id');
            $table->string('keterangan')->nullable()->after('uang_makan');
        });
    }

    public function down(): void
    {
        Schema::table('proyek_status', function (Blueprint $table) {
            $table->dropColumn(['kode', 'keterangan']);
        });
    }
};
