<?php

namespace Database\Seeders;

use App\Models\AbsensiHarian;
use App\Models\AgenAsuransi;
use App\Models\Armada;
use App\Models\ArmadaLokasiHistory;
use App\Models\Cicilan;
use App\Models\Claim;
use App\Models\Crew;
use App\Models\CrewProyekTunjangan;
use App\Models\CrewTunjangan;
use App\Models\DokumenArmada;
use App\Models\Jabatan;
use App\Models\JenisAset;
use App\Models\JenisAsuransi;
use App\Models\JenisDokumen;
use App\Models\Kasbon;
use App\Models\Lokasi;
use App\Models\Page;
use App\Models\PeriodeCutoff;
use App\Models\PerusahaanAsuransi;
use App\Models\PolisAsuransi;
use App\Models\ProyekStatus;
use App\Models\StandarDokumen;
use App\Models\User;
use App\Models\UserPagePermission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pages (matches PRD Section 5.2 & 11)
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

        $pages = [];
        foreach ($pagesData as $p) {
            $pages[$p['key']] = Page::updateOrCreate(['key' => $p['key']], $p);
        }

        // 2. Users (Admin, Pegawai Input Budi, Pegawai Acc Doni)
        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator Rimasa',
                'password' => Hash::make('password'),
                'role_type' => 'admin',
                'is_active' => true,
            ]
        );

        $inputA = User::updateOrCreate(
            ['username' => 'budi'],
            [
                'name' => 'Budi',
                'password' => Hash::make('password'),
                'role_type' => 'pegawai',
                'is_active' => true,
            ]
        );

        $accB = User::updateOrCreate(
            ['username' => 'doni'],
            [
                'name' => 'Doni',
                'password' => Hash::make('password'),
                'role_type' => 'pegawai',
                'is_active' => true,
            ]
        );

        // Permissions for Pegawai Input (Budi)
        $inputPerms = [
            'dashboard' => ['can_view' => true],
            'dashboard_crew' => ['can_view' => true],
            'master_crew' => ['can_view' => true, 'can_create' => true, 'can_edit' => true],
            'absensi_harian' => ['can_view' => true, 'can_create' => true, 'can_edit' => true],
            'master_armada' => ['can_view' => true, 'can_create' => true, 'can_edit' => true],
            'posisi_armada' => ['can_view' => true, 'can_create' => true, 'can_edit' => true],
            'master_proyek' => ['can_view' => true, 'can_create' => true, 'can_edit' => true],
            'master_dokumen' => ['can_view' => true, 'can_create' => true, 'can_edit' => true],
        ];
        foreach ($inputPerms as $key => $flags) {
            UserPagePermission::updateOrCreate(
                ['user_id' => $inputA->id, 'page_id' => $pages[$key]->id],
                array_merge(['can_view' => false, 'can_create' => false, 'can_edit' => false, 'can_delete' => false, 'can_approve' => false], $flags)
            );
        }

        // Permissions for Pegawai Acc (Doni)
        $accPerms = [
            'dashboard' => ['can_view' => true],
            'dashboard_crew' => ['can_view' => true],
            'master_crew' => ['can_view' => true],
            'absensi_harian' => ['can_view' => true, 'can_approve' => true],
            'acc_absensi' => ['can_view' => true, 'can_approve' => true],
            'master_armada' => ['can_view' => true],
            'posisi_armada' => ['can_view' => true],
            'slip_gaji' => ['can_view' => true],
            'master_asuransi' => ['can_view' => true],
        ];
        foreach ($accPerms as $key => $flags) {
            UserPagePermission::updateOrCreate(
                ['user_id' => $accB->id, 'page_id' => $pages[$key]->id],
                array_merge(['can_view' => false, 'can_create' => false, 'can_edit' => false, 'can_delete' => false, 'can_approve' => false], $flags)
            );
        }

        // 3. Master Lokasi, Jenis Aset & Armada
        Lokasi::firstOrCreate(['nama' => 'Dumai'], ['kode' => 'D', 'keterangan' => 'Area operasional Dumai']);
        Lokasi::firstOrCreate(['nama' => 'Padang'], ['kode' => 'P', 'keterangan' => 'Area operasional Padang']);
        Lokasi::firstOrCreate(['nama' => 'Samarinda'], ['kode' => 'S', 'keterangan' => 'Area operasional Samarinda']);

        $tb = JenisAset::firstOrCreate(['kode' => 'TB'], ['nama' => 'Tugboat', 'kategori' => 'kapal']);
        $tk = JenisAset::firstOrCreate(['kode' => 'TK'], ['nama' => 'Tongkang', 'kategori' => 'kapal']);
        JenisAset::firstOrCreate(['kode' => 'CRN'], ['nama' => 'Crane', 'kategori' => 'crane']);

        $asp23 = Armada::firstOrCreate(['kode' => 'asp23'], ['nama' => 'TB ASP 23', 'jenis_aset_id' => $tb->id, 'lokasi' => 'Dumai', 'lokasi_mulai' => now()->subDays(25)->toDateString(), 'lokasi_selesai' => null]);
        $asp25 = Armada::firstOrCreate(['kode' => 'asp25'], ['nama' => 'TB ASP 25', 'jenis_aset_id' => $tb->id, 'lokasi' => 'Padang', 'lokasi_mulai' => now()->subDays(40)->toDateString(), 'lokasi_selesai' => null]);
        $mwt06 = Armada::firstOrCreate(['kode' => 'mwt06'], ['nama' => 'TB MWT 06', 'jenis_aset_id' => $tb->id, 'lokasi' => 'Samarinda', 'lokasi_mulai' => now()->subDays(60)->toDateString(), 'lokasi_selesai' => null]);
        $tk2711 = Armada::firstOrCreate(['kode' => 'tk2711'], ['nama' => 'TK 2711', 'jenis_aset_id' => $tk->id, 'lokasi' => 'Dumai', 'lokasi_mulai' => now()->subDays(30)->toDateString(), 'lokasi_selesai' => null]);

        // Sample Armada Location History
        ArmadaLokasiHistory::firstOrCreate(
            ['armada_id' => $asp23->id, 'lokasi' => 'Padang', 'tanggal_mulai' => now()->subDays(90)->toDateString()],
            ['tanggal_selesai' => now()->subDays(26)->toDateString(), 'keterangan' => 'Proyek awal di Padang', 'created_by' => $admin->id]
        );
        ArmadaLokasiHistory::firstOrCreate(
            ['armada_id' => $asp23->id, 'lokasi' => 'Dumai', 'tanggal_mulai' => now()->subDays(25)->toDateString()],
            ['tanggal_selesai' => null, 'keterangan' => 'Mutasi operasi ke Dumai', 'created_by' => $admin->id]
        );
        ArmadaLokasiHistory::firstOrCreate(
            ['armada_id' => $asp25->id, 'lokasi' => 'Dumai', 'tanggal_mulai' => now()->subDays(120)->toDateString()],
            ['tanggal_selesai' => now()->subDays(41)->toDateString(), 'keterangan' => 'Operasi sebelumnya di Dumai', 'created_by' => $admin->id]
        );
        ArmadaLokasiHistory::firstOrCreate(
            ['armada_id' => $asp25->id, 'lokasi' => 'Padang', 'tanggal_mulai' => now()->subDays(40)->toDateString()],
            ['tanggal_selesai' => null, 'keterangan' => 'Penempatan aktif Padang', 'created_by' => $admin->id]
        );
        ArmadaLokasiHistory::firstOrCreate(
            ['armada_id' => $mwt06->id, 'lokasi' => 'Samarinda', 'tanggal_mulai' => now()->subDays(60)->toDateString()],
            ['tanggal_selesai' => null, 'keterangan' => 'Penempatan aktif Samarinda', 'created_by' => $admin->id]
        );
        ArmadaLokasiHistory::firstOrCreate(
            ['armada_id' => $tk2711->id, 'lokasi' => 'Dumai', 'tanggal_mulai' => now()->subDays(30)->toDateString()],
            ['tanggal_selesai' => null, 'keterangan' => 'Penempatan aktif Dumai', 'created_by' => $admin->id]
        );

        // 4. Master Jabatan & Proyek/Status
        $nakhoda = Jabatan::firstOrCreate(['nama' => 'Nakhoda']);
        $kkm = Jabatan::firstOrCreate(['nama' => 'KKM']);
        $mualim = Jabatan::firstOrCreate(['nama' => 'Mualim I']);
        $abk = Jabatan::firstOrCreate(['nama' => 'ABK / Juru Mudi']);

        $proyekA = ProyekStatus::firstOrCreate(['nama' => 'Dumai'], [
            'kode' => 'D', 'kategori' => 'proyek', 'tunjangan_proyek' => 100000, 'premi_laut' => 0, 'uang_makan' => 45000, 'keterangan' => 'Proyek & area operasional Dumai',
        ]);
        $proyekB = ProyekStatus::firstOrCreate(['nama' => 'Padang'], [
            'kode' => 'P', 'kategori' => 'proyek', 'tunjangan_proyek' => 125000, 'premi_laut' => 0, 'uang_makan' => 50000, 'keterangan' => 'Proyek & area operasional Padang',
        ]);
        $proyekC = ProyekStatus::firstOrCreate(['nama' => 'Samarinda'], [
            'kode' => 'S', 'kategori' => 'proyek', 'tunjangan_proyek' => 110000, 'premi_laut' => 0, 'uang_makan' => 45000, 'keterangan' => 'Proyek & area operasional Samarinda',
        ]);

        // 5. Master Crew (NIK, Nama, Jabatan, Bank, No Rekening, Pemilik Rekening)
        $crewSeeds = [
            ['nik' => 'RMS-001', 'nama' => 'Capt. Hendra Wijaya', 'jabatan_id' => $nakhoda->id, 'bank' => 'BCA', 'rek' => '5270123456', 'pemilik' => 'Hendra Wijaya', 'gaji' => 8500000, 'pin' => '1023', 'tgl_hired' => '2022-03-10', 'armada_id' => $asp23->id, 'proyek_status_id' => $proyekA->id],
            ['nik' => 'RMS-002', 'nama' => 'Budi Santoso', 'jabatan_id' => $kkm->id, 'bank' => 'Mandiri', 'rek' => '1310004567890', 'pemilik' => 'Budi Santoso', 'gaji' => 7200000, 'pin' => '1024', 'tgl_hired' => '2022-08-15', 'armada_id' => $asp23->id, 'proyek_status_id' => $proyekA->id],
            ['nik' => 'RMS-003', 'nama' => 'Rahmat Hidayat', 'jabatan_id' => $mualim->id, 'bank' => 'BRI', 'rek' => '008901023456501', 'pemilik' => 'Rahmat Hidayat', 'gaji' => 5500000, 'pin' => '1025', 'tgl_hired' => '2023-01-20', 'armada_id' => $asp25->id, 'proyek_status_id' => $proyekB->id],
            ['nik' => 'RMS-004', 'nama' => 'Surya Pratama', 'jabatan_id' => $abk->id, 'bank' => 'BNI', 'rek' => '0456789123', 'pemilik' => 'Surya Pratama', 'gaji' => 5000000, 'pin' => '1026', 'tgl_hired' => '2023-06-05', 'armada_id' => $mwt06->id, 'proyek_status_id' => $proyekC->id],
            ['nik' => 'RMS-005', 'nama' => 'Agus Setiawan', 'jabatan_id' => $abk->id, 'bank' => 'BCA', 'rek' => '5270987654', 'pemilik' => 'Agus Setiawan', 'gaji' => 4500000, 'pin' => '1027', 'tgl_hired' => '2024-02-01', 'armada_id' => null, 'proyek_status_id' => null],
        ];

        $crews = [];
        foreach ($crewSeeds as $cs) {
            $crew = Crew::firstOrNew(['nama' => $cs['nama']]);
            $crew->fill([
                'nik' => $cs['nik'],
                'jabatan_id' => $cs['jabatan_id'],
                'nama_bank' => $cs['bank'],
                'no_rekening' => $cs['rek'],
                'nama_pemilik_rekening' => $cs['pemilik'],
                'bpjs_tk' => 100000,
                'bpjs_kes' => 50000,
                'pin_hash' => Hash::make($cs['pin']),
                'tgl_hired' => $cs['tgl_hired'],
                'armada_id' => $cs['armada_id'],
                'proyek_status_id' => $cs['proyek_status_id'],
                'is_active' => true,
            ]);
            $crew->setGajiPokokValue($cs['gaji']);
            $crew->save();
            $crews[] = $crew;

            // Default eligible project allowances + Tunjangan Kinerja & Komunikasi
            foreach ([$proyekA, $proyekB, $proyekC] as $pr) {
                CrewProyekTunjangan::firstOrCreate(
                    ['crew_id' => $crew->id, 'proyek_status_id' => $pr->id],
                    ['nominal_harian' => null, 'is_active' => true]
                );
            }
            CrewTunjangan::firstOrCreate(
                ['crew_id' => $crew->id, 'nama' => 'Tunjangan Kinerja'],
                ['nominal' => 500000, 'tipe' => 'per_periode', 'is_active' => true]
            );
            CrewTunjangan::firstOrCreate(
                ['crew_id' => $crew->id, 'nama' => 'Tunjangan Komunikasi'],
                ['nominal' => 150000, 'tipe' => 'per_periode', 'is_active' => true]
            );
        }

        // Sample Attendance for 7 days so Dashboard Matriks Crew shows D, D, D / P, P, P / S, S, S
        for ($offset = 5; $offset >= 0; $offset--) {
            $tgl = now()->subDays($offset)->toDateString();
            foreach ($crews as $idx => $crew) {
                $status = $crew->armada_id ? 'hadir' : 'rumah';
                if ($idx === 1 && $offset === 1) {
                    $status = 'cuti';
                }
                AbsensiHarian::updateOrCreate(
                    ['tanggal' => $tgl, 'crew_id' => $crew->id],
                    [
                        'armada_id' => $crew->armada_id,
                        'proyek_status_id' => $crew->proyek_status_id,
                        'lokasi' => $crew->armada?->lokasi,
                        'status_kehadiran' => $status,
                        'is_approved' => $offset >= 1,
                        'input_by' => $inputA->id,
                        'approved_by' => $offset >= 1 ? $accB->id : null,
                        'approved_at' => $offset >= 1 ? now()->subDays($offset)->endOfDay() : null,
                    ]
                );
            }
        }

        // Sample Cut Off, Kasbon, Cicilan, Claim
        $periode = PeriodeCutoff::firstOrCreate(
            ['nama' => 'Cut Off ' . now()->format('M Y')],
            [
                'tanggal_mulai' => now()->startOfMonth()->toDateString(),
                'tanggal_selesai' => now()->endOfMonth()->toDateString(),
                'status' => 'open',
            ]
        );

        Kasbon::firstOrCreate(
            ['crew_id' => $crews[3]->id, 'tanggal' => now()->subDays(5)->toDateString()],
            ['nominal' => 2000000, 'keterangan' => 'Kasbon kebutuhan keluarga', 'periode_cutoff_id' => $periode->id, 'created_by' => $admin->id]
        );
        Claim::firstOrCreate(
            ['crew_id' => $crews[3]->id, 'tanggal' => now()->subDays(3)->toDateString()],
            ['nominal' => 500000, 'keterangan' => 'Claim perlengkapan', 'periode_cutoff_id' => $periode->id, 'created_by' => $admin->id]
        );
        Cicilan::firstOrCreate(
            ['crew_id' => $crews[1]->id, 'keterangan' => 'Pinjaman koperasi'],
            ['total_pinjaman' => 3000000, 'nominal_per_periode' => 500000, 'sisa_pinjaman' => 2000000, 'is_active' => true]
        );

        // 6. Dokumen Armada (expired, expiring soon, active)
        $dokKonstruksi = JenisDokumen::firstOrCreate(['nama' => 'Sertifikat Konstruksi']);
        $dokAntiFouling = JenisDokumen::firstOrCreate(['nama' => 'Sertifikat Anti Fouling']);
        $dokGarisMuat = JenisDokumen::firstOrCreate(['nama' => 'Sertifikat Garis Muat']);
        $dokKeselamatan = JenisDokumen::firstOrCreate(['nama' => 'Sertifikat Keselamatan Perlengkapan']);

        foreach ([$dokKonstruksi, $dokAntiFouling, $dokGarisMuat, $dokKeselamatan] as $jd) {
            StandarDokumen::firstOrCreate(['jenis_aset_id' => $tb->id, 'jenis_dokumen_id' => $jd->id]);
            StandarDokumen::firstOrCreate(['jenis_aset_id' => $tk->id, 'jenis_dokumen_id' => $jd->id]);
        }

        $dokSeeds = [
            [$asp23, $dokKonstruksi, 'DOC-ASP23-001', now()->subYear(), now()->subDays(12), 'PT Agen Samudra', 4500000], // EXPIRED
            [$asp23, $dokAntiFouling, 'DOC-ASP23-002', now()->subMonths(11), now()->addDays(14), 'PT Agen Samudra', 3200000], // EXPIRING SOON
            [$asp25, $dokGarisMuat, 'DOC-ASP25-003', now()->subMonths(10), now()->addDays(22), 'CV Maritim Jaya', 2800000], // EXPIRING SOON
            [$mwt06, $dokKeselamatan, 'DOC-MWT06-004', now()->subMonths(4), now()->addMonths(8), 'PT Agen Samudra', 3500000], // ACTIVE
            [$tk2711, $dokKonstruksi, 'DOC-TK2711-005', now()->subYear(), now()->subDays(3), 'CV Maritim Jaya', 5100000], // EXPIRED
        ];

        foreach ($dokSeeds as [$armada, $jd, $no, $on, $off, $agen, $biaya]) {
            DokumenArmada::firstOrCreate(
                ['armada_id' => $armada->id, 'jenis_dokumen_id' => $jd->id],
                [
                    'no_dokumen' => $no,
                    'berlaku_on' => $on->toDateString(),
                    'berlaku_off' => $off->toDateString(),
                    'agen_pengurus' => $agen,
                    'biaya_terakhir' => $biaya,
                ]
            );
        }

        // 7. Asuransi (Crane & Kapal — including uninsured K25, K27, K28 from PRD!)
        $cpm = JenisAsuransi::firstOrCreate(['kode' => 'CPM'], ['nama' => "Contractor's Plant & Machinery", 'kategori_aset' => 'crane']);
        $marine = JenisAsuransi::firstOrCreate(['kode' => 'MARINE'], ['nama' => 'Marine Crane', 'kategori_aset' => 'crane']);
        JenisAsuransi::firstOrCreate(['kode' => 'WOB'], ['nama' => 'WOB', 'kategori_aset' => 'crane']);
        $mhl = JenisAsuransi::firstOrCreate(['kode' => 'MHL'], ['nama' => 'Marine Hull', 'kategori_aset' => 'kapal']);
        $pni = JenisAsuransi::firstOrCreate(['kode' => 'PNI'], ['nama' => 'Protection & Indemnity (P&I)', 'kategori_aset' => 'kapal']);

        $aswata = PerusahaanAsuransi::firstOrCreate(['nama' => 'Aswata']);
        $msig = PerusahaanAsuransi::firstOrCreate(['nama' => 'MSIG']);
        $kbru = AgenAsuransi::firstOrCreate(['nama' => 'kbru'], ['kontak' => '021-5550199']);

        $crnJenis = JenisAset::firstOrCreate(['kode' => 'CRN'], ['nama' => 'Crane', 'kategori' => 'crane']);

        $k19 = Armada::firstOrCreate(['kode' => 'K19'], [
            'nama' => 'CRANE K19 (Kato KR25HV)',
            'jenis_aset_id' => $crnJenis->id,
            'merk' => 'Kato',
            'tipe_unit' => 'KR25HV',
            'serial_number' => 'L1234AJ',
            'no_lambung_sejenis' => 'K20-K24',
            'is_active' => true,
        ]);
        Armada::firstOrCreate(['kode' => 'K25'], [
            'nama' => 'CRANE K25 (Kato KR25HV)',
            'jenis_aset_id' => $crnJenis->id,
            'merk' => 'Kato',
            'tipe_unit' => 'KR25HV',
            'serial_number' => 'L1240AJ',
            'is_active' => true,
        ]);
        Armada::firstOrCreate(['kode' => 'K27'], [
            'nama' => 'CRANE K27 (Kobelco RK250)',
            'jenis_aset_id' => $crnJenis->id,
            'merk' => 'Kobelco',
            'tipe_unit' => 'RK250',
            'serial_number' => 'K9921BK',
            'is_active' => true,
        ]);
        Armada::firstOrCreate(['kode' => 'K28'], [
            'nama' => 'CRANE K28 (Tadano GR300)',
            'jenis_aset_id' => $crnJenis->id,
            'merk' => 'Tadano',
            'tipe_unit' => 'GR300',
            'serial_number' => 'T8841TD',
            'is_active' => true,
        ]);

        PolisAsuransi::firstOrCreate(
            ['armada_id' => $k19->id, 'jenis_asuransi_id' => $cpm->id],
            [
                'aset_type' => 'crane',
                'aset_id' => $k19->id,
                'perusahaan_asuransi_id' => $aswata->id,
                'agen_asuransi_id' => $kbru->id,
                'no_polis' => 'POL-CPM-K19-01',
                'nilai_pertanggungan' => 1000000000,
                'berlaku_on' => now()->subMonths(11)->toDateString(),
                'berlaku_off' => now()->addDays(18)->toDateString(), // EXPIRING SOON
                'share_sejenis' => true,
            ]
        );
        PolisAsuransi::firstOrCreate(
            ['armada_id' => $k19->id, 'jenis_asuransi_id' => $marine->id],
            [
                'aset_type' => 'crane',
                'aset_id' => $k19->id,
                'perusahaan_asuransi_id' => $msig->id,
                'agen_asuransi_id' => $kbru->id,
                'no_polis' => 'POL-MAR-K19-02',
                'nilai_pertanggungan' => 850000000,
                'berlaku_on' => now()->subYear()->toDateString(),
                'berlaku_off' => now()->subDays(5)->toDateString(), // EXPIRED
            ]
        );
        PolisAsuransi::firstOrCreate(
            ['armada_id' => $asp23->id, 'jenis_asuransi_id' => $mhl->id],
            [
                'aset_type' => 'kapal',
                'aset_id' => $asp23->id,
                'perusahaan_asuransi_id' => $aswata->id,
                'agen_asuransi_id' => $kbru->id,
                'no_polis' => 'POL-MHL-ASP23-01',
                'nilai_pertanggungan' => 4500000000,
                'berlaku_on' => now()->subMonths(3)->toDateString(),
                'berlaku_off' => now()->addMonths(9)->toDateString(), // ACTIVE
            ]
        );
        PolisAsuransi::firstOrCreate(
            ['armada_id' => $asp25->id, 'jenis_asuransi_id' => $pni->id],
            [
                'aset_type' => 'kapal',
                'aset_id' => $asp25->id,
                'perusahaan_asuransi_id' => $msig->id,
                'agen_asuransi_id' => $kbru->id,
                'no_polis' => 'POL-PNI-ASP25-01',
                'nilai_pertanggungan' => 3000000000,
                'berlaku_on' => now()->subMonths(11)->toDateString(),
                'berlaku_off' => now()->addDays(9)->toDateString(), // EXPIRING SOON
            ]
        );
    }
}
