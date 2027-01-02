<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\JenisAset;
use App\Models\JenisAsuransi;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeds ONLY essential application structure (pages, dropdown references, and initial admin)
 * without any dummy operational data. Safe & idempotent to run in production.
 */
class ProductionBaseSeeder extends Seeder
{
    public function run(): void
    {
        $pagesData = [
            ['key' => 'dashboard', 'name' => 'Dashboard Monitoring', 'group_name' => 'Dashboard', 'route_path' => '/dashboard', 'sort_order' => 1],
            ['key' => 'dashboard_crew', 'name' => 'Dashboard Crew', 'group_name' => 'Master Crew', 'route_path' => '/crew-dashboard', 'sort_order' => 2],
            ['key' => 'master_crew', 'name' => 'Master Crew', 'group_name' => 'Master Crew', 'route_path' => '/crew', 'sort_order' => 3],
            ['key' => 'acc_crew', 'name' => 'Acc Crew', 'group_name' => 'Master Crew', 'route_path' => '/crew/acc', 'sort_order' => 4],
            ['key' => 'surat_kontrak', 'name' => 'Surat Kontrak', 'group_name' => 'Master Crew', 'route_path' => '/crew/kontrak', 'sort_order' => 5],
            ['key' => 'absensi_harian', 'name' => 'Absensi Crew', 'group_name' => 'Master Crew', 'route_path' => '/absensi', 'sort_order' => 6],
            ['key' => 'acc_absensi', 'name' => 'Acc Absensi', 'group_name' => 'Master Crew', 'route_path' => '/absensi/acc', 'sort_order' => 7],
            ['key' => 'delete_absensi', 'name' => 'Delete Absensi', 'group_name' => 'Master Crew', 'route_path' => '/absensi/delete', 'sort_order' => 8],
            ['key' => 'master_armada', 'name' => 'Master Armada', 'group_name' => 'Master Armada', 'route_path' => '/armada', 'sort_order' => 8],
            ['key' => 'posisi_armada', 'name' => 'Posisi Armada', 'group_name' => 'Master Armada', 'route_path' => '/armada/posisi', 'sort_order' => 9],
            ['key' => 'master_proyek', 'name' => 'Master Proyek / Lokasi', 'group_name' => 'Standalone', 'route_path' => '/proyek', 'sort_order' => 10],
            ['key' => 'master_tunjangan', 'name' => 'Tunjangan', 'group_name' => 'Master Tunjangan & Potongan', 'route_path' => '/tunjangan', 'sort_order' => 11],
            ['key' => 'acc_tunjangan', 'name' => 'Acc Tunjangan', 'group_name' => 'Master Tunjangan & Potongan', 'route_path' => '/tunjangan/acc', 'sort_order' => 12],
            ['key' => 'uang_makan', 'name' => 'Uang Makan', 'group_name' => 'Master Tunjangan & Potongan', 'route_path' => '/uang-makan', 'sort_order' => 13],
            ['key' => 'potongan_kasbon', 'name' => 'Kasbon', 'group_name' => 'Potongan', 'route_path' => '/potongan/kasbon', 'sort_order' => 14],
            ['key' => 'potongan_klaim', 'name' => 'Klaim', 'group_name' => 'Potongan', 'route_path' => '/potongan/klaim', 'sort_order' => 15],
            ['key' => 'potongan_bpjs', 'name' => 'BPJS TK & BPJS Kes', 'group_name' => 'Potongan', 'route_path' => '/potongan/bpjs', 'sort_order' => 16],
            ['key' => 'slip_gaji', 'name' => 'Cut Off Penggajian', 'group_name' => 'Penggajian', 'route_path' => '/penggajian', 'sort_order' => 17],
            ['key' => 'rekap_gaji', 'name' => 'Rekap Detail Slip Gaji', 'group_name' => 'Penggajian', 'route_path' => '/penggajian/rekap', 'sort_order' => 18],
            ['key' => 'rekap_tunjangan', 'name' => 'Rekap Tunjangan', 'group_name' => 'Penggajian', 'route_path' => '/penggajian/tunjangan-rekap', 'sort_order' => 19],
            ['key' => 'cuti_diuangkan', 'name' => 'Cuti Diuangkan', 'group_name' => 'Penggajian', 'route_path' => '/penggajian/cuti-diuangkan', 'sort_order' => 20],
            ['key' => 'resign_settlement', 'name' => 'Final Settlement', 'group_name' => 'Resign', 'route_path' => '/penggajian/resign', 'sort_order' => 21],
            ['key' => 'rekap_tunjangan_resign', 'name' => 'Rekap Tunjangan Resign', 'group_name' => 'Resign', 'route_path' => '/penggajian/resign-tunjangan', 'sort_order' => 22],
            ['key' => 'master_dokumen', 'name' => 'Dokumen Armada', 'group_name' => 'Dokumen', 'route_path' => '/dokumen', 'sort_order' => 23],
            ['key' => 'master_asuransi', 'name' => 'Monitoring Asuransi', 'group_name' => 'Asuransi', 'route_path' => '/asuransi', 'sort_order' => 24],
            ['key' => 'hak_akses', 'name' => 'User & Hak Akses', 'group_name' => 'Pengaturan', 'route_path' => '/pengaturan/akses', 'sort_order' => 25],
            ['key' => 'sesi_audit', 'name' => 'Sesi Aktif & Audit Log', 'group_name' => 'Pengaturan', 'route_path' => '/pengaturan/keamanan', 'sort_order' => 26],
        ];

        foreach ($pagesData as $p) {
            Page::updateOrCreate(['key' => $p['key']], $p);
        }

        // Default Admin (only created if no users exist yet)
        if (User::count() === 0) {
            $configuredPassword = env('ADMIN_DEFAULT_PASSWORD');
            $initialPassword = is_string($configuredPassword) && trim($configuredPassword) !== ''
                ? $configuredPassword
                : Str::password(16);

            User::create([
                'name' => 'Administrator Rimasa',
                'username' => 'admin',
                'password' => Hash::make($initialPassword),
                'role_type' => 'admin',
                'is_active' => true,
                'must_change_password' => true,
            ]);

            if (! is_string($configuredPassword) || trim($configuredPassword) === '') {
                $this->command?->warn("Initial admin created with generated password (please change immediately): {$initialPassword}");
            }
        }

        // Essential dropdown references
        JenisAset::firstOrCreate(['kode' => 'TB'], ['nama' => 'Tugboat', 'kategori' => 'kapal']);
        JenisAset::firstOrCreate(['kode' => 'TK'], ['nama' => 'Tongkang', 'kategori' => 'kapal']);
        JenisAset::firstOrCreate(['kode' => 'CRN'], ['nama' => 'Crane', 'kategori' => 'crane']);

        // Seed default jabatan hanya saat tabel masih kosong (agar jabatan yang dihapus user tidak muncul lagi saat redeploy)
        if (Jabatan::count() === 0) {
            foreach ([
                'Nakhoda',
                'Mualim',
                'KKM',
                'Masinis',
                'Juru Mudi',
                'Oiler',
                'Barge Master',
                'Operator Crane',
                'Rigger',
                'Opt. Winchi',
                'Helper',
                'Sopir',
                'HSE',
                'Co Pelaksana',
                'Site Manager',
                'Site Engineer',
                'Mekanik',
                'Welder',
            ] as $jab) {
                Jabatan::firstOrCreate(['nama' => $jab]);
            }
        }

        $jenisAsuransi = [
            ['kode' => 'MHL', 'nama' => 'Marine Hull & Machinery', 'kategori_aset' => 'kapal'],
            ['kode' => 'PNI', 'nama' => 'Protection & Indemnity (P&I)', 'kategori_aset' => 'kapal'],
            ['kode' => 'CPM', 'nama' => 'Contractors Plant & Machinery', 'kategori_aset' => 'crane'],
            ['kode' => 'MARINE', 'nama' => 'Marine Cargo / Transit', 'kategori_aset' => 'crane'],
            ['kode' => 'WOB', 'nama' => 'Work on Board (WOB)', 'kategori_aset' => 'crane'],
        ];
        foreach ($jenisAsuransi as $ja) {
            JenisAsuransi::firstOrCreate(['kode' => $ja['kode']], $ja);
        }
    }
}
