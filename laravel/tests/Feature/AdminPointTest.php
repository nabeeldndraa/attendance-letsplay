<?php

namespace Tests\Feature;

use App\Models\Presensi;
use App\Models\RiwayatPoin;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPointTest extends TestCase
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

    public function test_admin_point_page_lists_active_participants_with_current_month_points(): void
    {
        $admin = $this->createUser('admin@example.com', 'admin');
        $participant = $this->createUser('peserta@example.com');
        $inactive = $this->createUser('nonaktif@example.com', 'user', 'nonaktif');

        $this->createPresensi($participant, '2026-10-27', 10);
        $this->createPresensi($participant, '2026-09-30', 50);
        RiwayatPoin::create([
            'id_user' => $participant->getKey(),
            'poin' => 25,
            'keterangan' => 'Workshop',
            'periode_bulan' => '2026-10',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tambah-point'))
            ->assertOk()
            ->assertSee('Peserta Magang')
            ->assertSee('35')
            ->assertDontSee('nonaktif@example.com')
            ->assertViewHas('interns', function ($interns) use ($participant, $inactive) {
                return $interns->count() === 1
                    && $interns->first()->id === $participant->getKey()
                    && $interns->first()->poin === 35
                    && ! $interns->contains('id', $inactive->getKey());
            });
    }

    public function test_admin_can_award_points_to_multiple_active_participants(): void
    {
        $admin = $this->createUser('admin@example.com', 'admin');
        $first = $this->createUser('peserta1@example.com');
        $second = $this->createUser('peserta2@example.com');

        $this->actingAs($admin)
            ->post(route('admin.tambah-point.store'), [
                'user_ids' => [$first->getKey(), $second->getKey()],
                'poin' => 50,
                'keterangan' => 'Workshop Desain',
            ])
            ->assertRedirect(route('admin.tambah-point'))
            ->assertSessionHas('success', '50 poin berhasil diberikan kepada 2 peserta (total 100 poin).');

        $this->assertDatabaseCount('riwayat_poin', 2);
        $this->assertDatabaseHas('riwayat_poin', [
            'id_user' => $first->getKey(),
            'id_presensi' => null,
            'poin' => 50,
            'keterangan' => 'Workshop Desain (ditambahkan oleh Admin)',
            'periode_bulan' => '2026-10',
        ]);
        $this->assertDatabaseHas('riwayat_poin', [
            'id_user' => $second->getKey(),
            'poin' => 50,
            'periode_bulan' => '2026-10',
        ]);
        $this->assertDatabaseCount('user_notifications', 2);
        $this->assertDatabaseHas('user_notifications', [
            'id_user' => $first->getKey(),
            'kategori' => 'poin',
            'judul' => 'Poin Bonus Bertambah',
        ]);
    }

    public function test_only_admins_can_open_or_submit_manual_point_awards(): void
    {
        $participant = $this->createUser('peserta@example.com');

        $this->actingAs($participant)
            ->get(route('admin.tambah-point'))
            ->assertForbidden();

        $this->actingAs($participant)
            ->post(route('admin.tambah-point.store'), [
                'user_ids' => [$participant->getKey()],
                'poin' => 10,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('riwayat_poin', 0);
    }

    private function createUser(
        string $email,
        string $role = 'user',
        string $status = 'aktif'
    ): User {
        return User::create([
            'nama' => $role === 'admin' ? 'Admin' : 'Peserta Magang',
            'asal_instansi' => 'Universitas Contoh',
            'bidang_magang' => 'Backend Developer',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-30',
            'no_wa' => '081234567890',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'status_akun' => $status,
        ]);
    }

    private function createPresensi(User $user, string $tanggal, int $poin): Presensi
    {
        return Presensi::create([
            'id_user' => $user->getKey(),
            'tanggal' => $tanggal,
            'jam_presensi' => '09:00:00',
            'tipe_kerja' => 'WFH',
            'latitude_user' => 0,
            'longitude_user' => 0,
            'progress_hari_ini' => 'Mengerjakan tugas.',
            'status_presensi' => 'Tepat Waktu',
            'status_konfirmasi' => '-',
            'point_didapat' => $poin,
        ]);
    }
}
