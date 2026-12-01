<?php

namespace Tests\Feature;

use App\Models\Presensi;
use App\Models\RiwayatPoin;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-10-28 11:15:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_dashboard_uses_attendance_records_for_its_tables_and_summaries(): void
    {
        $admin = $this->createUser('admin@example.com', 'admin');

        for ($index = 1; $index <= 6; $index++) {
            $participant = $this->createUser("peserta{$index}@example.com");
            $menunggu = $index === 6;

            Presensi::create([
                'id_user' => $participant->getKey(),
                'tanggal' => '2026-10-28',
                'jam_presensi' => sprintf('08:%02d:00', $index),
                'tipe_kerja' => 'WFH',
                'latitude_user' => 0,
                'longitude_user' => 0,
                'progress_hari_ini' => $menunggu ? 'Ada alasan izin keluarga.' : 'Mengerjakan tugas.',
                'status_presensi' => $menunggu ? 'Terlambat' : 'Tepat Waktu',
                'status_konfirmasi' => $menunggu ? 'Diajukan' : '-',
                'point_didapat' => $menunggu ? 5 : 10,
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('6 data')
            ->assertSee('Ada alasan izin keluarga.')
            ->assertDontSee('Blablabla')
            ->assertViewHas('statistik', function (array $statistik) {
                return $statistik['total_peserta_aktif'] === 6
                    && $statistik['total_presensi_hari_ini'] === 6
                    && $statistik['tepat_waktu'] === 5
                    && $statistik['terlambat'] === 1
                    && $statistik['menunggu_konfirmasi'] === 1
                    && $statistik['wfh'] === 6;
            })
            ->assertViewHas('ringkasanBulanIni', [
                'hadir' => 5,
                'terlambat' => 1,
                'alpha' => 0,
            ])
            ->assertViewHas('menungguKonfirmasi', function ($menunggu) {
                return $menunggu->count() === 1
                    && $menunggu->first()->progress_hari_ini === 'Ada alasan izin keluarga.';
            });

        $response->assertViewHas('leaderboardBulanIni', function ($leaderboard) {
            return $leaderboard->count() === 3
                && (int) $leaderboard->first()->poin === 10;
        });
    }

    public function test_admin_monthly_leaderboard_includes_manually_awarded_points(): void
    {
        $admin = $this->createUser('admin@example.com', 'admin');
        $first = $this->createUser('first@example.com');
        $second = $this->createUser('second@example.com');
        $this->createPresensi($first, 10);
        $this->createPresensi($second, 10);
        RiwayatPoin::create([
            'id_user' => $second->getKey(),
            'poin' => 100,
            'keterangan' => 'Workshop',
            'periode_bulan' => '2026-10',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('leaderboardBulanIni', function ($leaderboard) use ($second) {
                return $leaderboard->first()->id === $second->getKey()
                    && (int) $leaderboard->first()->poin === 110;
            });
    }

    private function createPresensi(User $user, int $poin): Presensi
    {
        return Presensi::create([
            'id_user' => $user->getKey(),
            'tanggal' => '2026-10-28',
            'jam_presensi' => '08:00:00',
            'tipe_kerja' => 'WFH',
            'latitude_user' => 0,
            'longitude_user' => 0,
            'progress_hari_ini' => 'Mengerjakan tugas.',
            'status_presensi' => 'Tepat Waktu',
            'status_konfirmasi' => '-',
            'point_didapat' => $poin,
        ]);
    }

    private function createUser(string $email, string $role = 'user'): User
    {
        return User::create([
            'nama' => $role === 'admin' ? 'Admin' : 'Peserta '.substr($email, 7, 1),
            'asal_instansi' => 'Universitas Contoh',
            'bidang_magang' => 'Backend Developer',
            'tanggal_mulai' => '2026-10-28',
            'tanggal_selesai' => '2026-10-28',
            'no_wa' => '081234567890',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'status_akun' => 'aktif',
        ]);
    }
}
