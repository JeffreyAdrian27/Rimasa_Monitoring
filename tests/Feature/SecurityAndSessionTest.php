<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityAndSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unauthenticated_direct_url_access_is_blocked_and_redirected_to_login(): void
    {
        foreach (['/dashboard', '/crew', '/absensi', '/penggajian', '/dokumen', '/asuransi', '/pengaturan/akses'] as $path) {
            $response = $this->get($path);
            $response->assertRedirect();
            $this->assertStringContainsString('/login', (string) $response->headers->get('Location'));
        }
    }

    public function test_unauthenticated_api_endpoints_return_401_without_data(): void
    {
        foreach (['/api/auth/me', '/api/dashboard', '/api/crews', '/api/payroll', '/api/security/users'] as $endpoint) {
            $this->getJson($endpoint)->assertStatus(401);
        }
    }

    public function test_anti_dorking_and_security_headers_are_present(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('User-agent: *', $robots);
        $this->assertStringContainsString('Disallow: /', $robots);

        $response = $this->get('/login');
        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_login_rate_limiting_and_generic_error_message(): void
    {
        RateLimiter::clear('login:budi|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'username' => 'budi',
                'password' => 'WrongPass123!',
            ])
                ->assertStatus(422)
                ->assertJson(['message' => 'Username atau password salah.']);
        }

        $this->postJson('/api/auth/login', [
            'username' => 'budi',
            'password' => 'WrongPass123!',
        ])->assertStatus(429);
    }

    public function test_server_side_page_permissions_and_sensitive_field_hiding(): void
    {
        $inputUser = User::where('username', 'budi')->firstOrFail();

        // budi can view crews, but gaji_pokok is hidden because they lack slip_gaji permission
        $res = $this->actingAs($inputUser)->getJson('/api/crews');
        $res->assertOk();
        $res->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private');
        $this->assertFalse($res->json('can_view_sensitive'));
        $this->assertArrayNotHasKey('gaji_pokok', $res->json('crews.0'));

        // budi cannot access admin user management or approve attendance
        $this->actingAs($inputUser)->getJson('/api/security/users')->assertStatus(403);
        $this->actingAs($inputUser)->postJson('/api/absensi/approve', ['tanggal' => now()->toDateString()])->assertStatus(403);
    }

    public function test_force_logout_revokes_active_session_immediately(): void
    {
        RateLimiter::clear('login:admin|127.0.0.1');

        $login = $this->postJson('/api/auth/login', [
            'username' => 'admin',
            'password' => 'password',
        ]);
        $login->assertOk();

        $this->getJson('/api/auth/me')->assertOk();

        // Simulate admin revoking the session in user_sessions table
        UserSession::query()->update(['revoked_at' => now()]);

        $this->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_crew_range_attendance_populates_matrix_codes(): void
    {
        $budi = User::where('username', 'budi')->firstOrFail();
        $crew = \App\Models\Crew::firstOrFail();

        $start = now()->addDays(1)->toDateString();
        $mid = now()->addDays(2)->toDateString();
        $end = now()->addDays(3)->toDateString();

        $this->actingAs($budi)->postJson('/api/absensi/range', [
            'crew_ids' => [$crew->id],
            'start_date' => $start,
            'end_date' => $end,
            'lokasi' => 'Dumai',
            'status_kehadiran' => 'hadir',
        ])->assertOk()->assertJsonPath('saved', 3);

        $matrix = $this->actingAs($budi)->getJson("/api/absensi/matrix?start_date={$start}&end_date={$end}&lokasi=Dumai");
        $matrix->assertOk();

        $row = collect($matrix->json('rows'))->firstWhere('crew_id', $crew->id);
        $this->assertNotNull($row);
        $this->assertSame('D', $row['cells'][$start]['code']);
        $this->assertSame('D', $row['cells'][$mid]['code']);
        $this->assertSame('D', $row['cells'][$end]['code']);
    }

    public function test_armada_location_move_closes_previous_open_history(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $armada = \App\Models\Armada::where('kode', 'asp23')->firstOrFail();

        $moveDate = now()->toDateString();
        $expectedClose = $moveDate;

        $this->actingAs($admin)->postJson("/api/armada/{$armada->id}/history", [
            'lokasi' => 'Samarinda',
            'tanggal_mulai' => $moveDate,
            'tanggal_selesai' => null,
            'keterangan' => 'Pindah operasi ke Samarinda',
        ])->assertStatus(201);

        $histories = $armada->fresh()->lokasiHistory()->get();
        $openRows = $histories->whereNull('tanggal_selesai');
        $this->assertCount(1, $openRows);
        $this->assertSame('Samarinda', $openRows->first()->lokasi);

        $prevDumai = $histories->firstWhere('lokasi', 'Dumai');
        $this->assertNotNull($prevDumai);
        $this->assertSame($expectedClose, $prevDumai->tanggal_selesai?->toDateString());
    }

    public function test_payroll_upah_harian_div_30_and_multi_project_tunjangan_split(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $crew = \App\Models\Crew::firstOrFail();
        $dumai = \App\Models\ProyekStatus::where('nama', 'Dumai')->firstOrFail();
        $padang = \App\Models\ProyekStatus::where('nama', 'Padang')->firstOrFail();
        // Tunjangan proyek diinput per bulan (÷ 30 per hari): Dumai 3jt/bln = 100rb/hr, Padang 3.75jt/bln = 125rb/hr
        $dumai->update(['tunjangan_proyek' => 3000000]);
        $padang->update(['tunjangan_proyek' => 3750000]);

        $crew->setGajiPokokValue(6000000);
        $crew->save();

        \App\Models\CrewTunjangan::create([
            'crew_id' => $crew->id,
            'nama' => 'Tunjangan Jabatan',
            'nominal' => 300000,
            'tipe' => 'per_periode',
            'is_active' => true,
        ]);

        $periode = \App\Models\PeriodeCutoff::create([
            'nama' => 'Test Split 30 Hari',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-01-31', // 31-day month, still capped/divided by 30!
            'status' => 'open',
        ]);

        // 15 days in Dumai + 15 days in Padang = 30 approved days
        for ($d = 1; $d <= 15; $d++) {
            \App\Models\AbsensiHarian::create([
                'tanggal' => sprintf('2026-01-%02d', $d),
                'crew_id' => $crew->id,
                'proyek_status_id' => $dumai->id,
                'lokasi' => 'Dumai',
                'status_kehadiran' => 'hadir',
                'is_approved' => true,
            ]);
        }
        for ($d = 16; $d <= 30; $d++) {
            \App\Models\AbsensiHarian::create([
                'tanggal' => sprintf('2026-01-%02d', $d),
                'crew_id' => $crew->id,
                'proyek_status_id' => $padang->id,
                'lokasi' => 'Padang',
                'status_kehadiran' => 'hadir',
                'is_approved' => true,
            ]);
        }

        $this->actingAs($admin)->postJson("/api/payroll/periode/{$periode->id}/generate")->assertOk();

        $slip = \App\Models\SlipGaji::with('details')
            ->where('periode_cutoff_id', $periode->id)
            ->where('crew_id', $crew->id)
            ->firstOrFail();

        // 6,000,000 + (15*100,000) + (15*125,000) + 500,000 + 150,000 + 300,000 = 10,325,000
        $this->assertEquals(10325000.0, (float) $slip->total_pendapatan);
        $this->assertNotNull($slip->details->firstWhere('komponen', 'Tunjangan Proyek Dumai (15 hr)'));
        $this->assertNotNull($slip->details->firstWhere('komponen', 'Tunjangan Proyek Padang (15 hr)'));
        $this->assertNotNull($slip->details->firstWhere('komponen', 'Tunjangan Jabatan'));
    }
}
