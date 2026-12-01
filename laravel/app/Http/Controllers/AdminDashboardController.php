<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\Presensi;
use App\Models\RiwayatPoin;
use App\Models\User;
use App\Services\AdminRequestDecisionService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        // Hanya admin yang boleh mengakses dashboard
        abort_unless($request->user()->role === 'admin', 403);

        $hariIni = Carbon::now('Asia/Jakarta')->toDateString();

        $presensiHariIni = Presensi::where('tanggal', $hariIni);

        // Statistik presensi hari ini
        $statistik = [
            'total_peserta_aktif' => User::where('role', 'user')
                ->where('status_akun', 'aktif')
                ->count(),

            'total_presensi_hari_ini' => (clone $presensiHariIni)->count(),

            'tepat_waktu' => (clone $presensiHariIni)
                ->where('status_presensi', 'Tepat Waktu')
                ->count(),

            'terlambat' => (clone $presensiHariIni)
                ->where('status_presensi', 'Terlambat')
                ->count(),

            'menunggu_konfirmasi' => Presensi::query()
                ->where('status_konfirmasi', 'Diajukan')
                ->count(),

            'wfo' => (clone $presensiHariIni)
                ->where('tipe_kerja', 'WFO')
                ->count(),

            'wfh' => (clone $presensiHariIni)
                ->where('tipe_kerja', 'WFH')
                ->count(),
        ];

        // Sepuluh presensi terbaru
        $presensiTerbaru = Presensi::with('user:id,nama,bidang_magang')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_presensi')
            ->limit(10)
            ->get()
            ->map(function ($presensi) {
                return [
                    'id_presensi' => $presensi->id_presensi,
                    'nama' => $presensi->user?->nama,
                    'bidang_magang' => $presensi->user?->bidang_magang,
                    'tanggal' => $presensi->tanggal,
                    'jam_presensi' => $presensi->jam_presensi,
                    'tipe_kerja' => $presensi->tipe_kerja,
                    'status_presensi' => $presensi->status_presensi,
                    'status_konfirmasi' => $presensi->status_konfirmasi,
                    'point_didapat' => $presensi->point_didapat,
                ];
            });

        // Daftar peserta magang
        $daftarPeserta = User::where('role', 'user')
            ->select(
                'id',
                'nama',
                'asal_instansi',
                'bidang_magang',
                'tanggal_mulai',
                'tanggal_selesai',
                'status_akun'
            )
            ->orderBy('nama')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'tanggal' => $hariIni,
                'statistik' => $statistik,
                'presensi_terbaru' => $presensiTerbaru,
                'daftar_peserta' => $daftarPeserta,
            ],
        ]);
    }


    public function dashboard(Request $request)
    {
        // Hanya admin yang boleh mengakses dashboard
        abort_unless($request->user()->role === 'admin', 403);

        $now = Carbon::now('Asia/Jakarta');
        $hariIni = $now->toDateString();
        $bulanPilih = $now->copy()->startOfMonth();
        $bulanRequest = $request->query('bulan');

        if (is_string($bulanRequest) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanRequest)) {
            $bulanPilih = Carbon::createFromFormat('!Y-m', $bulanRequest, 'Asia/Jakarta');

            if ($bulanPilih->gt($now)) {
                $bulanPilih = $now->copy()->startOfMonth();
            }
        }

        $awalBulan = $bulanPilih->copy()->startOfMonth();
        $akhirBulan = $bulanPilih->copy()->endOfMonth()->min($now->copy()->startOfDay());
        $presensiHariIni = Presensi::query()->whereDate('tanggal', $hariIni);
        $presensiBulan = Presensi::query()->whereBetween('tanggal', [
            $awalBulan->toDateString(),
            $akhirBulan->toDateString(),
        ]);

        $statistik = [
            'total_peserta_aktif' => User::query()
                ->where('role', 'user')
                ->where('status_akun', 'aktif')
                ->count(),
            'total_presensi_hari_ini' => (clone $presensiHariIni)->count(),
            'tepat_waktu' => (clone $presensiHariIni)
                ->where('status_presensi', 'Tepat Waktu')
                ->count(),
            'terlambat' => (clone $presensiHariIni)
                ->where(function ($query) {
                    $query->whereIn('status_presensi', ['Terlambat', 'Menunggu Konfirmasi'])
                        ->orWhere('status_konfirmasi', 'Diajukan');
                })
                ->count(),
            'menunggu_konfirmasi' => Presensi::query()
                ->where('status_konfirmasi', 'Diajukan')
                ->count(),
            'wfo' => (clone $presensiHariIni)->where('tipe_kerja', 'WFO')->count(),
            'wfh' => (clone $presensiHariIni)->where('tipe_kerja', 'WFH')->count(),
        ];

        $jumlahPresensi = Presensi::query()->count();
        $presensiTerbaru = Presensi::with('user:id,nama,bidang_magang')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_presensi')
            ->orderByDesc('id_presensi')
            ->limit(10)
            ->get();

        $menungguKonfirmasi = Presensi::query()
            ->with('user:id,nama,bidang_magang')
            ->where('status_konfirmasi', 'Diajukan')
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_presensi')
            ->orderByDesc('id_presensi')
            ->get();

        $presensiUntukRingkasan = (clone $presensiBulan)
            ->get(['id_user', 'tanggal', 'status_presensi']);
        $ringkasanBulanIni = [
            'hadir' => $presensiUntukRingkasan
                ->where('status_presensi', 'Tepat Waktu')
                ->count(),
            'terlambat' => $presensiUntukRingkasan
                ->whereIn('status_presensi', ['Terlambat', 'Menunggu Konfirmasi'])
                ->count(),
            'alpha' => 0,
        ];

        $pesertaBulan = User::query()
            ->where('role', 'user')
            ->whereDate('tanggal_mulai', '<=', $akhirBulan->toDateString())
            ->whereDate('tanggal_selesai', '>=', $awalBulan->toDateString())
            ->get(['id', 'tanggal_mulai', 'tanggal_selesai']);
        $presensiPerPeserta = $presensiUntukRingkasan->groupBy('id_user');
        $izinDisetujuiPerPeserta = LeaveRequest::query()
            ->where('status', 'Disetujui')
            ->whereBetween('tanggal', [
                $awalBulan->toDateString(),
                $akhirBulan->toDateString(),
            ])
            ->get(['id_user', 'tanggal'])
            ->groupBy('id_user');

        foreach ($pesertaBulan as $peserta) {
            $mulai = Carbon::parse($peserta->tanggal_mulai, 'Asia/Jakarta');
            $selesai = Carbon::parse($peserta->tanggal_selesai, 'Asia/Jakarta');

            if ($mulai->lt($awalBulan)) {
                $mulai = $awalBulan->copy();
            }

            if ($selesai->gt($akhirBulan)) {
                $selesai = $akhirBulan->copy();
            }

            if ($mulai->gt($selesai)) {
                continue;
            }

            $presensiTanggal = $presensiPerPeserta
                ->get($peserta->getKey(), collect())
                ->mapWithKeys(fn ($row) => [Carbon::parse($row->tanggal)->toDateString() => true]);
            $izinTanggal = $izinDisetujuiPerPeserta
                ->get($peserta->getKey(), collect())
                ->mapWithKeys(fn ($row) => [Carbon::parse($row->tanggal)->toDateString() => true]);

            foreach (CarbonPeriod::create($mulai, $selesai) as $tanggal) {
                if (
                    $tanggal->isWeekday()
                    && ! $presensiTanggal->has($tanggal->toDateString())
                    && ! $izinTanggal->has($tanggal->toDateString())
                ) {
                    $ringkasanBulanIni['alpha']++;
                }
            }
        }

        $leaderboardBulanIni = (clone $presensiBulan)
            ->join('users', 'users.id', '=', 'presensi.id_user')
            ->where('users.role', 'user')
            ->selectRaw('users.id, users.nama, SUM(presensi.point_didapat) as poin')
            ->groupBy('users.id', 'users.nama')
            ->orderByDesc('poin')
            ->orderBy('users.nama')
            ->get()
            ->keyBy('id');

        $poinBonusBulanIni = RiwayatPoin::query()
            ->with('user:id,nama')
            ->where('periode_bulan', $bulanPilih->format('Y-m'))
            ->get()
            ->groupBy('id_user');

        foreach ($poinBonusBulanIni as $idUser => $catatanPoin) {
            $baris = $leaderboardBulanIni->get($idUser);

            if (! $baris) {
                $baris = (object) [
                    'id' => $idUser,
                    'nama' => $catatanPoin->first()->user?->nama ?? 'Peserta',
                    'poin' => 0,
                ];
                $leaderboardBulanIni->put($idUser, $baris);
            }

            $baris->poin = (int) $baris->poin + (int) $catatanPoin->sum('poin');
        }

        $leaderboardBulanIni = $leaderboardBulanIni
            ->sort(function ($a, $b) {
                return ((int) $b->poin <=> (int) $a->poin)
                    ?: strcmp($a->nama, $b->nama);
            })
            ->values()
            ->take(3);

        $daftarPeserta = User::where('role', 'user')
            ->select(
                'id',
                'nama',
                'asal_instansi',
                'bidang_magang',
                'tanggal_mulai',
                'tanggal_selesai',
                'status_akun'
            )
            ->orderBy('nama')
            ->get();

        return view('admin.dashboard', compact(
            'hariIni',
            'bulanPilih',
            'statistik',
            'presensiTerbaru',
            'jumlahPresensi',
            'menungguKonfirmasi',
            'ringkasanBulanIni',
            'leaderboardBulanIni',
            'daftarPeserta'
        ));
    }


    public function konfirmasiPresensi(
        Request $request,
        $id,
        AdminRequestDecisionService $decisionService
    )
    {
        // Pastikan hanya admin yang dapat melakukan konfirmasi
        abort_unless($request->user()->role === 'admin', 403);

        $validated = $request->validate([
            'keputusan' => ['required', 'in:Disetujui,Ditolak'],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ]);

        $processed = $decisionService->decideAttendance(
            (int) $id,
            $request->user(),
            $validated['keputusan'],
            $validated['catatan_admin'] ?? null
        );

        if (! $processed) {
            return back()->with(
                'error',
                'Presensi ini sudah diproses atau tidak sedang menunggu konfirmasi.'
            );
        }

        return back()->with(
            'success',
            'Konfirmasi presensi berhasil disimpan.'
        );
    }


    public function dataPresensi(\Illuminate\Http\Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $query = \App\Models\Presensi::with([
            'user',
            'lokasiKantor',
            'adminKonfirmasi',
        ]);

        // Pencarian nama peserta
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->whereHas('user', function ($q) use ($search) {
                $q->where('nama', 'like', '%' . $search . '%');
            });
        }

        // Filter tanggal mulai
        if ($request->filled('tanggal_mulai')) {
            $query->whereDate(
                'tanggal',
                '>=',
                $request->input('tanggal_mulai')
            );
        }

        // Filter tanggal akhir
        if ($request->filled('tanggal_selesai')) {
            $query->whereDate(
                'tanggal',
                '<=',
                $request->input('tanggal_selesai')
            );
        }

        // Filter status presensi
        if ($request->filled('status_presensi')) {
            $query->where(
                'status_presensi',
                $request->input('status_presensi')
            );
        }

        // Filter tipe kerja
        if ($request->filled('tipe_kerja')) {
            $query->where(
                'tipe_kerja',
                $request->input('tipe_kerja')
            );
        }

        $presensi = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_presensi')
            ->paginate(15)
            ->withQueryString();

        return view('admin.data-presensi', [
            'presensi' => $presensi,
            'filter' => $request->only([
                'search',
                'tanggal_mulai',
                'tanggal_selesai',
                'status_presensi',
                'tipe_kerja',
            ]),
        ]);
    }
}
