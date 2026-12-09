<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crew_proyek_tunjangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
            $table->foreignId('proyek_status_id')->constrained('proyek_status')->cascadeOnDelete();
            $table->decimal('nominal_harian', 14, 2)->nullable(); // null = ikut tarif Master Proyek
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['crew_id', 'proyek_status_id']);
        });

        Schema::create('crew_tunjangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crew_id')->constrained('crews')->cascadeOnDelete();
            $table->string('nama', 120); // Tunjangan Kinerja, Tunjangan Komunikasi, atau custom
            $table->decimal('nominal', 14, 2)->default(0);
            $table->string('tipe', 20)->default('per_periode'); // per_periode, per_hari
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crew_tunjangan');
        Schema::dropIfExists('crew_proyek_tunjangan');
    }
};
