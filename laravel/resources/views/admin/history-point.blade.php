{{--
    HALAMAN ADMIN: HISTORY TAMBAHAN POINT
    Admin melihat rincian poin tambahan yang sudah pernah diberikan ke peserta magang.

    Data dari controller (opsional, backend TIDAK diubah):
      $riwayat   : paginator. Tiap item:
                     user->nama, user->email, user->asal_instansi,
                     user->total_poin (total poin peserta saat ini),
                     poin (int), keterangan (nullable), created_at
      $ringkasan : (opsional) ['total_poin' =>, 'total_pemberian' =>, 'total_penerima' =>]
      $daftarBulan : (opsional) koleksi 'YYYY-MM' untuk pilihan periode
    Request GET: q (cari), bulan (YYYY-MM), urut (terbaru|terlama|poin)
    Route: admin.history-point (halaman ini), admin.tambah-point (tombol tambah)

    Selama controller belum mengirim $riwayat, halaman memakai DATA DUMMY.
--}}
@extends('layouts.admin')
@section('title', 'History Tambahan Point')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/admin-history-point.css') }}">
@endpush

@section('content')
@php
    // ---- Filter ----
    $kataCari   = trim((string) request('q'));
    $bulanReq   = (string) request('bulan');
    $bulan      = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanReq) ? $bulanReq : '';
    $urut       = in_array(request('urut'), ['terlama', 'poin'], true) ? request('urut') : 'terbaru';
    $filterAktif = $kataCari !== '' || $bulan !== '' || $urut !== 'terbaru';

    $namaBulan = fn (string $ym) => \Carbon\Carbon::createFromFormat('!Y-m', $ym)->locale('id')->translatedFormat('F Y');

    $opsiBulan = collect($daftarBulan ?? collect(range(0, 5))->map(fn ($i) => now()->subMonths($i)->format('Y-m')));

    $opsiUrut = [
        'terbaru' => 'Terbaru',
        'terlama' => 'Terlama',
        'poin'    => 'Poin Terbanyak',
    ];

    /*
     * TODO (backend): hapus blok dummy ini begitu controller mengirim $riwayat.
     */
    if (! isset($riwayat)) {
        $dummyRaw = collect([
            ['filah',          'nafilah@gmail.com',            'poltek',                   50,  'Workshop Desain 27 Nov',          '2026-11-27 14:10'],
            ['ikan',           'ikan@gmail.com',               'ikan',                     50,  'Workshop Desain 27 Nov',          '2026-11-27 14:10'],
            ['mrt',            'martarinarachminafilah@gmail.com', 'poltek jember',        100, 'Juara 1 Lomba Konten Internal',   '2026-11-20 16:45'],
            ['Budi Santoso',   'budi.santoso@gmail.com',       'Universitas Brawijaya',    25,  'Presentasi Mingguan Terbaik',     '2026-11-14 10:05'],
            ['Citra Lestari',  'citra.lestari@gmail.com',      'Politeknik Malang',        25,  'Presentasi Mingguan Terbaik',     '2026-11-14 10:05'],
            ['Dimas Prakoso',  'dimas.prakoso@gmail.com',      'Universitas Jember',       10,  'Membantu dokumentasi event',      '2026-11-09 17:20'],
            ['Eka Putri',      'eka.putri@gmail.com',          'Telkom University',        75,  'Internal Showcase Kolektive Space','2026-11-03 13:30'],
            ['Fajar Nugroho',  'fajar.nugroho@gmail.com',      'Universitas Brawijaya',    75,  'Internal Showcase Kolektive Space','2026-11-03 13:30'],
            ['Gita Permata',   'gita.permata@gmail.com',       'Politeknik Negeri Jember', 30,  'Volunteer Event Kampus',          '2026-10-28 09:15'],
            ['Hendra Wijaya',  'hendra.wijaya@gmail.com',      'Universitas Negeri Malang',40,  'Peserta Aktif Terbaik Oktober',   '2026-10-25 15:00'],
            ['filah',          'nafilah@gmail.com',            'poltek',                   20,  null,                              '2026-10-12 11:40'],
            ['mrt',            'martarinarachminafilah@gmail.com', 'poltek jember',        15,  'Lembur bantu deadline klien',     '2026-10-05 19:10'],
        ]);

        // total poin tiap peserta (contoh: jumlah semua pemberian di data dummy)
        $totalDummy = $dummyRaw->groupBy(0)->map(fn ($g) => $g->sum(fn ($d) => $d[3]));

        $dummy = $dummyRaw->map(fn ($d, $i) => (object) [
            'id'         => $i + 1,
            'user'       => (object) ['nama' => $d[0], 'email' => $d[1], 'asal_instansi' => $d[2], 'total_poin' => $totalDummy[$d[0]]],
            'poin'       => $d[3],
            'keterangan' => $d[4],
            'created_at' => \Carbon\Carbon::parse($d[5], 'Asia/Jakarta'),
        ]);

        $ringkasan = [
            'total_poin'      => $dummy->sum('poin'),
            'total_pemberian' => $dummy->count(),
            'total_penerima'  => $dummy->pluck('user.nama')->unique()->count(),
        ];

        if ($kataCari !== '') {
            $kunci = \Illuminate\Support\Str::lower($kataCari);
            $dummy = $dummy->filter(fn ($r) => \Illuminate\Support\Str::contains(
                \Illuminate\Support\Str::lower($r->user->nama . ' ' . $r->user->email . ' ' . $r->user->asal_instansi . ' ' . $r->keterangan),
                $kunci
            ));
        }
        if ($bulan !== '') {
            $dummy = $dummy->filter(fn ($r) => $r->created_at->format('Y-m') === $bulan);
        }

        $dummy = match ($urut) {
            'terlama' => $dummy->sortBy('created_at'),
            'poin'    => $dummy->sortByDesc('poin'),
            default   => $dummy->sortByDesc('created_at'),
        };

        $perHalaman = 6;
        $hal        = max(1, (int) request('page', 1));

        $riwayat = new \Illuminate\Pagination\LengthAwarePaginator(
            $dummy->forPage($hal, $perHalaman)->values(),
            $dummy->count(),
            $perHalaman,
            $hal,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    $riwayat->appends(request()->except('page'));

    $statTotalPoin   = $ringkasan['total_poin']      ?? null;
    $statPemberian   = $ringkasan['total_pemberian'] ?? $riwayat->total();
    $statPenerima    = $ringkasan['total_penerima']  ?? null;
    $adaTambah       = \Illuminate\Support\Facades\Route::has('admin.tambah-point');

    // ---- Nomor halaman (1 ... 4 5 6 ... 10) ----
    $halaman  = $riwayat->currentPage();
    $terakhir = $riwayat->lastPage();
    $jendela  = collect([1, $terakhir, $halaman - 1, $halaman, $halaman + 1])
        ->filter(fn ($p) => $p >= 1 && $p <= $terakhir)
        ->unique()->sort()->values();

    $fmt = fn ($n) => number_format((int) $n, 0, ',', '.');
@endphp

{{-- Ikon khusus halaman ini --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="hp-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
</svg>

<div class="hp">

    {{-- ===== JUDUL + TOMBOL TAMBAH POINT ===== --}}
    <div class="hp-head">
        <div>
            <h1>History Tambahan Point</h1>
            <p>Lihat rincian poin tambahan yang sudah diberikan kepada peserta magang.</p>
        </div>

        @if ($adaTambah)
            <a href="{{ route('admin.tambah-point') }}" class="hp-btn hp-btn--primary hp-btn--lg">
                <svg aria-hidden="true"><use href="#hp-plus"/></svg>
                Tambah Point
            </a>
        @endif
    </div>


    {{-- ===== STATISTIK ===== --}}
    <section class="hp-stats">
        <article class="hp-stat">
            <span>Total poin diberikan</span>
            <strong>{{ $statTotalPoin !== null ? $fmt($statTotalPoin) : '–' }}</strong>
        </article>

        <article class="hp-stat">
            <span>Jumlah pemberian poin</span>
            <strong>{{ $fmt($statPemberian) }}</strong>
        </article>

        <article class="hp-stat">
            <span>Peserta penerima</span>
            <strong>{{ $statPenerima !== null ? $fmt($statPenerima) : '–' }}</strong>
        </article>
    </section>


    {{-- ===== FILTER + PENCARIAN (GET, berlaku saat tombol "Cari" ditekan) ===== --}}
    <form action="{{ route('admin.history-point') }}" method="GET" class="hp-search">

        {{-- Periode --}}
        <div class="hp-filter">
            <span class="hp-filter-label">Periode</span>
            <div class="hp-select" data-select>
                <input type="hidden" name="bulan" value="{{ $bulan }}">

                <button type="button" class="hp-select-btn" aria-haspopup="listbox" aria-expanded="false">
                    <span class="hp-select-text {{ $bulan === '' ? 'is-placeholder' : '' }}">{{ $bulan !== '' ? $namaBulan($bulan) : 'Semua Periode' }}</span>
                    <svg class="hp-select-arrow" aria-hidden="true"><use href="#i-chevron-down"/></svg>
                </button>

                <ul class="hp-select-list" role="listbox" hidden>
                    <li>
                        <button type="button" role="option" data-value=""
                                class="hp-option {{ $bulan === '' ? 'is-selected' : '' }}">Semua Periode</button>
                    </li>
                    @foreach ($opsiBulan as $ym)
                        <li>
                            <button type="button" role="option" data-value="{{ $ym }}"
                                    class="hp-option {{ $bulan === $ym ? 'is-selected' : '' }}">{{ $namaBulan($ym) }}</button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Urutkan --}}
        <div class="hp-filter">
            <span class="hp-filter-label">Urutkan</span>
            <div class="hp-select" data-select>
                <input type="hidden" name="urut" value="{{ $urut }}">

                <button type="button" class="hp-select-btn" aria-haspopup="listbox" aria-expanded="false">
                    <span class="hp-select-text">{{ $opsiUrut[$urut] }}</span>
                    <svg class="hp-select-arrow" aria-hidden="true"><use href="#i-chevron-down"/></svg>
                </button>

                <ul class="hp-select-list" role="listbox" hidden>
                    @foreach ($opsiUrut as $nilai => $teks)
                        <li>
                            <button type="button" role="option" data-value="{{ $nilai }}"
                                    class="hp-option {{ $urut === $nilai ? 'is-selected' : '' }}">{{ $teks }}</button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Pencarian --}}
        <label class="hp-search-field">
            <svg aria-hidden="true"><use href="#i-search"/></svg>
            <input type="text" name="q" value="{{ $kataCari }}"
                   placeholder="Cari nama, instansi, keterangan..." autocomplete="off">
        </label>

        <button type="submit" class="hp-btn hp-btn--primary hp-btn--lg">Cari</button>

        @if ($filterAktif)
            <a href="{{ route('admin.history-point') }}" class="hp-btn hp-btn--light hp-btn--lg">Reset</a>
        @endif
    </form>


    {{-- ===== RIWAYAT ===== --}}
    <section class="hp-panel">

        <h2 class="hp-panel-title">Riwayat Pemberian Poin</h2>

        <div class="hp-table-wrap">
            <table class="hp-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Peserta</th>
                        <th>Keterangan / Event</th>
                        <th>Poin</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($riwayat as $r)
                        @php
                            $waktu   = $r->created_at;
                            $tglText = $waktu?->locale('id')->translatedFormat('d M Y') ?? '-';
                            $jamText = $waktu?->format('H:i') ?? '';
                            $ket     = trim((string) $r->keterangan);
                            $totalUser = isset($r->user->total_poin) ? $fmt($r->user->total_poin) : null;
                        @endphp
                        <tr class="hp-row" tabindex="0"
                            data-nama="{{ $r->user->nama ?? '-' }}"
                            data-email="{{ $r->user->email ?? '-' }}"
                            data-instansi="{{ $r->user->asal_instansi ?? '-' }}"
                            data-poin="{{ $fmt($r->poin) }}"
                            data-ket="{{ $ket }}"
                            data-total="{{ $totalUser ?? '' }}"
                            data-waktu="{{ $waktu?->locale('id')->translatedFormat('d F Y') }}{{ $jamText ? ', ' . $jamText . ' WIB' : '' }}">

                            <td class="hp-no">{{ $riwayat->firstItem() + $loop->index }}</td>

                            <td>
                                <div class="hp-name">{{ $r->user->nama ?? '-' }}</div>
                                <div class="hp-muted">{{ $r->user->asal_instansi ?? '' }}</div>
                            </td>

                            <td>
                                @if ($ket !== '')
                                    <span class="hp-ket">{{ \Illuminate\Support\Str::limit($ket, 70) }}</span>
                                @else
                                    <span class="hp-muted">Tanpa keterangan</span>
                                @endif
                            </td>

                            <td>
                                <span class="hp-poin">+{{ $fmt($r->poin) }}</span>
                            </td>

                            <td>
                                {{ $tglText }}
                                <div class="hp-muted">{{ $jamText }} WIB</div>
                            </td>

                            <td>
                                <button type="button" class="hp-btn hp-btn--detail" data-detail>Detail</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="hp-empty">
                                @if ($filterAktif)
                                    Tidak ada riwayat yang cocok dengan pencarian atau filter.
                                @else
                                    Belum ada poin tambahan yang diberikan.
                                    @if ($adaTambah)
                                        <br><a href="{{ route('admin.tambah-point') }}">Beri poin pertama sekarang</a>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>


        {{-- ===== PAGINATION ===== --}}
        <div class="hp-pager-wrap">
            <p class="hp-pager-info">
                Menampilkan {{ $riwayat->firstItem() ?? 0 }}–{{ $riwayat->lastItem() ?? 0 }}
                dari {{ $riwayat->total() }} riwayat
            </p>

            @if ($riwayat->hasPages())
                <nav class="hp-pager" aria-label="Navigasi halaman">
                    <ul>
                        <li>
                            @if ($riwayat->onFirstPage())
                                <span class="hp-page is-disabled">Sebelumnya</span>
                            @else
                                <a href="{{ $riwayat->previousPageUrl() }}" rel="prev" class="hp-page">Sebelumnya</a>
                            @endif
                        </li>

                        @foreach ($jendela as $i => $p)
                            @if ($i > 0 && $p - $jendela[$i - 1] > 1)
                                <li><span class="hp-page-gap">…</span></li>
                            @endif

                            <li>
                                @if ($p === $halaman)
                                    <span class="hp-page is-active" aria-current="page">{{ $p }}</span>
                                @else
                                    <a href="{{ $riwayat->url($p) }}" class="hp-page" aria-label="Halaman {{ $p }}">{{ $p }}</a>
                                @endif
                            </li>
                        @endforeach

                        <li>
                            @if ($riwayat->hasMorePages())
                                <a href="{{ $riwayat->nextPageUrl() }}" rel="next" class="hp-page">Berikutnya</a>
                            @else
                                <span class="hp-page is-disabled">Berikutnya</span>
                            @endif
                        </li>
                    </ul>
                </nav>
            @endif
        </div>

    </section>

</div>


{{-- ===== POP-UP DETAIL ===== --}}
<dialog class="hp-dialog" id="hpDetail" aria-labelledby="hpDetailJudul">
    <div class="hp-dialog-head">
        <h3 id="hpDetailJudul">Detail Pemberian Poin</h3>
        <button type="button" class="hp-dialog-x" id="hpDetailX" aria-label="Tutup">
            <svg aria-hidden="true"><use href="#i-x"/></svg>
        </button>
    </div>

    <div class="hp-dialog-body">
        <div class="hp-dialog-poin">
            <span>Poin diberikan</span>
            <strong id="hpDPoin"></strong>
        </div>

        <dl class="hp-dl">
            <div><dt>Peserta</dt><dd id="hpDNama"></dd></div>
            <div><dt>Email</dt><dd id="hpDEmail"></dd></div>
            <div><dt>Instansi</dt><dd id="hpDInstansi"></dd></div>
            <div><dt>Total poin saat ini</dt><dd id="hpDTotal"></dd></div>
            <div><dt>Waktu</dt><dd id="hpDWaktu"></dd></div>
            <div class="hp-dl-wide"><dt>Keterangan / event</dt><dd id="hpDKet"></dd></div>
        </dl>
    </div>

    <div class="hp-dialog-foot">
        <button type="button" class="hp-btn hp-btn--primary hp-btn--lg" id="hpDetailTutup">Tutup</button>
    </div>
</dialog>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/admin-history-point.js') }}"></script>
@endpush