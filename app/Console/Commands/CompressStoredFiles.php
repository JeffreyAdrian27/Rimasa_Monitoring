<?php

namespace App\Console\Commands;

use App\Models\StoredFile;
use Illuminate\Console\Command;

class CompressStoredFiles extends Command
{
    protected $signature = 'files:compress';

    protected $description = 'Kompres semua file PDF & gambar yang sudah tersimpan di tabel stored_files';

    public function handle(): int
    {
        $this->info('Memulai kompresi file di stored_files...');
        $stats = StoredFile::compressAllExisting();

        $beforeMb = number_format($stats['before_bytes'] / 1048576, 2);
        $afterMb = number_format($stats['after_bytes'] / 1048576, 2);
        $savedMb = number_format($stats['saved_bytes'] / 1048576, 2);

        $this->info("Diperiksa : {$stats['processed']} file");
        $this->info("Dikompres : {$stats['compressed']} file");
        $this->info("Dilewati  : {$stats['skipped']} file");
        $this->info("Ukuran    : {$beforeMb} MB -> {$afterMb} MB (hemat {$savedMb} MB)");

        if (! $stats['gs_available']) {
            $this->warn('Ghostscript (gs) tidak terdeteksi di mesin ini — hanya gambar JPG/PNG yang dikompres.');
        }

        return self::SUCCESS;
    }
}
