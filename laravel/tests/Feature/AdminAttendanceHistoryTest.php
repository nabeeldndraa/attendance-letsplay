<?php

namespace Tests\Feature;

use App\Models\Presensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAttendanceHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_attendance_history_shows_the_saved_progress(): void
    {
        $admin = User::create([
            'nama' => 'Admin',
            'asal_instansi' => 'Universitas Contoh',
            'bidang_magang' => 'Admin',
            'tanggal_mulai' => '2026-10-26',
            'tanggal_selesai' => '2026-10-30',
            'no_wa' => '081234567890',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);
        $participant = User::create([
            'nama' => 'Peserta Magang',
            'asal_instansi' => 'Universitas Contoh',
            'bidang_magang' => 'Backend Developer',
            'tanggal_mulai' => '2026-10-26',
            'tanggal_selesai' => '2026-10-30',
            'no_wa' => '081234567891',
            'email' => 'peserta@example.com',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status_akun' => 'aktif',
        ]);

        Presensi::create([
            'id_user' => $participant->getKey(),
            'tanggal' => '2026-10-27',
            'jam_presensi' => '08:00:00',
            'tipe_kerja' => 'WFH',
            'latitude_user' => 0,
            'longitude_user' => 0,
            'progress_hari_ini' => 'test',
            'status_presensi' => 'Tepat Waktu',
            'status_konfirmasi' => '-',
            'point_didapat' => 10,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.data-presensi'))
            ->assertOk()
            ->assertSee('test')
            ->assertDontSee('Mengerjakan halaman login');
    }
}
