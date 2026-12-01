<?php

namespace App\Http\Controllers;

use App\Models\RiwayatPoin;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminPointController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $now = Carbon::now('Asia/Jakarta');
        $periodeBulan = $now->format('Y-m');
        $awalBulan = $now->copy()->startOfMonth()->toDateString();
        $hariIni = $now->toDateString();

        $interns = User::query()
            ->select('id', 'nama', 'email', 'asal_instansi', 'bidang_magang')
            ->withSum([
                'presensi as poin_presensi' => fn ($query) => $query
                    ->whereBetween('tanggal', [$awalBulan, $hariIni]),
            ], 'point_didapat')
            ->withSum([
                'riwayatPoin as poin_bonus' => fn ($query) => $query
                    ->where('periode_bulan', $periodeBulan),
            ], 'poin')
            ->where('role', 'user')
            ->where('status_akun', 'aktif')
            ->orderBy('nama')
            ->get()
            ->map(function (User $user) {
                $user->instansi = $user->asal_instansi;
                $user->bidang = $user->bidang_magang;
                $user->poin = (int) $user->poin_presensi + (int) $user->poin_bonus;

                return $user;
            });

        return view('admin.tambah-point', compact('interns'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query
                        ->where('role', 'user')
                        ->where('status_akun', 'aktif')
                ),
            ],
            'poin' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'keterangan' => ['nullable', 'string', 'max:120'],
        ]);

        $admin = $request->user();
        $peserta = User::query()
            ->where('role', 'user')
            ->where('status_akun', 'aktif')
            ->whereIn('id', $validated['user_ids'])
            ->get();
        $jumlahPoin = (int) $validated['poin'];
        $keterangan = trim($validated['keterangan'] ?? '') ?: 'Bonus poin dari admin';
        $periodeBulan = Carbon::now('Asia/Jakarta')->format('Y-m');
        $totalPoin = $jumlahPoin * $peserta->count();

        DB::transaction(function () use (
            $admin,
            $peserta,
            $jumlahPoin,
            $keterangan,
            $periodeBulan
        ) {
            foreach ($peserta as $user) {
                RiwayatPoin::create([
                    'id_user' => $user->getKey(),
                    'id_presensi' => null,
                    'poin' => $jumlahPoin,
                    'keterangan' => mb_substr(
                        $keterangan.' (ditambahkan oleh '.$admin->nama.')',
                        0,
                        255
                    ),
                    'periode_bulan' => $periodeBulan,
                ]);

                UserNotification::create([
                    'id_user' => $user->getKey(),
                    'kategori' => 'poin',
                    'judul' => 'Poin Bonus Bertambah',
                    'isi' => "Kamu mendapatkan tambahan +{$jumlahPoin} poin. Keterangan: {$keterangan}.",
                    'url_tujuan' => url('/dashboard-test'),
                ]);
            }
        });

        return redirect()
            ->route('admin.tambah-point')
            ->with(
                'success',
                "{$jumlahPoin} poin berhasil diberikan kepada {$peserta->count()} peserta (total {$totalPoin} poin)."
            );
    }
}
