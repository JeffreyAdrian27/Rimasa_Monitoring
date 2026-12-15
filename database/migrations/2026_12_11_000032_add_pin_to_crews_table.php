<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crews', function (Blueprint $table) {
            if (! Schema::hasColumn('crews', 'pin')) {
                $table->string('pin', 20)->nullable()->unique()->after('nik');
            }
        });

        // Backfill PIN otomatis (2 digit tahun + 3 digit no urut) untuk crew existing yang belum punya PIN
        $crews = DB::table('crews')->whereNull('pin')->orderBy('id')->get(['id', 'tgl_hired']);
        $counters = [];

        foreach ($crews as $c) {
            $yy = $c->tgl_hired ? substr((string) $c->tgl_hired, 2, 2) : date('y');
            if (! isset($counters[$yy])) {
                $existingMax = DB::table('crews')
                    ->where('pin', 'like', $yy . '%')
                    ->pluck('pin')
                    ->map(fn ($p) => (int) substr((string) $p, 2))
                    ->max();
                $counters[$yy] = (int) ($existingMax ?? 0);
            }
            $counters[$yy]++;
            $pin = $yy . str_pad((string) $counters[$yy], 3, '0', STR_PAD_LEFT);
            DB::table('crews')->where('id', $c->id)->update(['pin' => $pin]);
        }
    }

    public function down(): void
    {
        Schema::table('crews', function (Blueprint $table) {
            if (Schema::hasColumn('crews', 'pin')) {
                $table->dropUnique(['pin']);
                $table->dropColumn('pin');
            }
        });
    }
};
