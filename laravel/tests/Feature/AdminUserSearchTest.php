<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_list_searches_across_user_fields(): void
    {
        $admin = $this->createUser('admin@example.com', 'admin');
        $participant = $this->createUser('rina@example.com', 'user', [
            'nama' => 'Rina Peserta',
            'no_wa' => '081234567890',
            'asal_instansi' => 'Studio Alpha',
            'bidang_magang' => 'Human Resource',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.data-user', ['search' => 'rina@example.com']))
            ->assertOk()
            ->assertSee($participant->nama);

        $this->get(route('admin.data-user', ['search' => '081234567890']))
            ->assertOk()
            ->assertSee($participant->nama);
    }

    public function test_admin_user_list_applies_filters_and_internship_month_overlap(): void
    {
        $admin = $this->createUser('admin@example.com', 'admin');
        $matching = $this->createUser('matching@example.com', 'user', [
            'nama' => 'Matching Participant',
            'asal_instansi' => 'Studio Alpha',
            'bidang_magang' => 'Human Resource',
            'tanggal_mulai' => '2026-09-20',
            'tanggal_selesai' => '2026-10-10',
        ]);

        $this->createUser('wrong-position@example.com', 'user', [
            'nama' => 'Wrong Position Participant',
            'asal_instansi' => 'Studio Alpha',
            'bidang_magang' => 'Programmer',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-31',
        ]);

        $this->createUser('outside-period@example.com', 'user', [
            'nama' => 'Outside Period Participant',
            'asal_instansi' => 'Studio Alpha',
            'bidang_magang' => 'Human Resource',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-11-30',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.data-user', [
                'instansi' => 'Studio Alpha',
                'bidang' => 'Human Resource',
                'periode' => '2026-10',
                'search' => 'Matching',
            ]))
            ->assertOk()
            ->assertSee($matching->nama)
            ->assertDontSee('Wrong Position Participant')
            ->assertDontSee('Outside Period Participant');
    }

    public function test_invalid_internship_period_is_rejected(): void
    {
        $admin = $this->createUser('admin@example.com', 'admin');

        $this->actingAs($admin)
            ->get(route('admin.data-user', ['periode' => '2026-13']))
            ->assertSessionHasErrors('periode');
    }

    private function createUser(string $email, string $role = 'user', array $attributes = []): User
    {
        return User::create(array_merge([
            'nama' => 'Peserta Magang',
            'asal_instansi' => 'Universitas Contoh',
            'bidang_magang' => 'Programmer',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2026-10-31',
            'no_wa' => '081234567890',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'status_akun' => 'aktif',
        ], $attributes));
    }
}
