{{--
    HALAMAN ADMIN: TAMBAH POINT USER
    Data peserta aktif dan total poin bulan berjalan disediakan controller.
    Form menyimpan bonus ke riwayat poin peserta yang dipilih.
--}}
@extends('layouts.admin')
@section('title', 'Tambah Point User')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin/admin-tambah-point.css') }}">
@endpush

@section('content')
    @php
        $totalPeserta = $interns->count();
        $idTerpilih   = collect(old('user_ids', []))->map(fn ($v) => (string) $v)->all();
    @endphp

    {{-- ikon khusus halaman ini --}}
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <symbol id="tp-tick" viewBox="0 0 24 24"><path d="m5 12.500 4.500 4.500L19 7.500"/></symbol>
    </svg>

    <div class="tp-head">
        <div class="tp-head-main">
            <x-page-hero title="Tambah Point User"
                        subtitle="Beri poin tambahan kepada peserta magang yang mengikuti event tertentu."
                        :back="route('admin.dashboard')" />
        </div>

        @if (\Illuminate\Support\Facades\Route::has('admin.history-point'))
            <a href="{{ route('admin.history-point') }}" class="tp-btn tp-btn--history">
                <svg class="ico" aria-hidden="true"><use href="#i-history"/></svg>
                History Point
            </a>
        @endif
    </div>

    @if (session('success'))
        <div class="tp-alert tp-alert--ok" role="status">{{ session('success') }}</div>
    @endif
    {{-- ===== Statistik ===== --}}
    <div class="tp-stats">
        <div class="tp-stat">
            <span class="tp-stat-label">Peserta aktif</span>
            <strong class="tp-stat-num">{{ $totalPeserta }}</strong>
        </div>
        <div class="tp-stat">
            <span class="tp-stat-label">Peserta dipilih</span>
            <strong class="tp-stat-num" id="tpStatDipilih">0</strong>
        </div>
        <div class="tp-stat">
            <span class="tp-stat-label">Total poin yang dibagikan</span>
            <strong class="tp-stat-num" id="tpStatTotal">0</strong>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.tambah-point.store') }}"
          id="tpForm" class="tp-layout" novalidate>
        @csrf

        {{-- ===== KIRI: pilih peserta ===== --}}
        <section class="tp-card tp-pick" aria-labelledby="tpJudulPilih">
            <div class="tp-pick-head">
                <h2 id="tpJudulPilih" class="tp-title">1. Pilih Peserta</h2>
                <button type="button" class="tp-jump" id="tpJump" hidden>Lanjut beri poin ↓</button>
            </div>

            <label class="tp-search">
                <svg class="ico" aria-hidden="true"><use href="#i-search"/></svg>
                <input type="search" id="tpCari" autocomplete="off"
                       placeholder="Cari nama, email, instansi..." aria-label="Cari peserta">
            </label>

            <div class="tp-bar">
                <label class="tp-check-all">
                    <input type="checkbox" id="tpSemua">
                    <span class="tp-box" aria-hidden="true"><svg class="ico"><use href="#tp-tick"/></svg></span>
                    <span>Pilih semua yang tampil</span>
                </label>
                <span class="tp-count" id="tpCount">Menampilkan {{ $totalPeserta }} dari {{ $totalPeserta }} peserta</span>
            </div>

            <div class="tp-table" role="group" aria-label="Daftar peserta">
                <div class="tp-thead" aria-hidden="true">
                    <span></span>
                    <span>Peserta</span>
                    <span class="tp-col-ins">Instansi</span>
                    <span class="tp-col-bid">Bidang Magang</span>
                    <span class="tp-col-poin">Poin Saat Ini</span>
                </div>

                <div class="tp-scroll" id="tpScroll">
                    @foreach ($interns as $u)
                        <label class="tp-row"
                               data-cari="{{ \Illuminate\Support\Str::lower($u->nama.' '.$u->email.' '.$u->instansi.' '.$u->bidang) }}">
                            <input type="checkbox" class="tp-check" name="user_ids[]" value="{{ $u->id }}"
                                   data-nama="{{ $u->nama }}" @checked(in_array((string) $u->id, $idTerpilih, true))>
                            <span class="tp-box" aria-hidden="true"><svg class="ico"><use href="#tp-tick"/></svg></span>

                            <span class="tp-person">
                                <span class="tp-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($u->nama, 0, 1)) }}</span>
                                <span class="tp-person-text">
                                    <strong>{{ $u->nama }}</strong>
                                    <small>{{ $u->email }}</small>
                                    <small class="tp-meta">{{ $u->instansi }} · {{ $u->bidang }}</small>
                                </span>
                            </span>

                            <span class="tp-col-ins">{{ $u->instansi }}</span>
                            <span class="tp-col-bid">{{ $u->bidang }}</span>
                            <span class="tp-col-poin">
                                @if (isset($u->poin))
                                    <b>{{ number_format($u->poin, 0, ',', '.') }}</b> poin
                                @else
                                    –
                                @endif
                            </span>
                        </label>
                    @endforeach

                    <div class="tp-empty" id="tpEmpty" hidden>
                        <svg class="ico" aria-hidden="true"><use href="#i-search"/></svg>
                        <p>Tidak ada peserta yang cocok dengan pencarian.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== KANAN: isi poin ===== --}}
        <aside class="tp-card tp-give" id="tpGive" aria-labelledby="tpJudulBeri">
            <h2 id="tpJudulBeri" class="tp-title">2. Beri Poin</h2>

            <div class="tp-field">
                <span class="tp-label">Peserta dipilih</span>
                <p class="tp-chips-empty" id="tpChipsEmpty">Belum ada peserta dipilih.</p>
                <ul class="tp-chips" id="tpChips" aria-live="polite"></ul>
                <p class="tp-error" id="tpErrPeserta" role="alert">{{ $errors->first('user_ids') ?: $errors->first('user_ids.0') }}</p>
            </div>

            <div class="tp-field">
                <label class="tp-label" for="tpPoin">Jumlah poin per peserta</label>
                <input type="number" id="tpPoin" name="poin" min="1" step="1" inputmode="numeric"
                       value="{{ old('poin') }}" placeholder="Contoh: 50"
                       class="tp-input {{ $errors->has('poin') ? 'is-invalid' : '' }}">
                <div class="tp-presets" role="group" aria-label="Pilihan cepat">
                    @foreach ([5, 10, 25, 50, 100] as $p)
                        <button type="button" class="tp-preset" data-poin="{{ $p }}">+{{ $p }}</button>
                    @endforeach
                </div>
                <p class="tp-error" id="tpErrPoin" role="alert">@error('poin'){{ $message }}@enderror</p>
            </div>

            <div class="tp-field">
                <label class="tp-label" for="tpKet">Keterangan / nama event </label>
                <input type="text" id="tpKet" name="keterangan" maxlength="120" class="tp-input"
                       value="{{ old('keterangan') }}" placeholder="Contoh: Workshop Desain 12 Nov">
            </div>

            <div class="tp-summary" id="tpSummary">Pilih peserta dan isi jumlah poin.</div>

            <button type="submit" class="tp-btn tp-btn--full" id="tpKirim">
                <svg class="ico" aria-hidden="true"><use href="#i-star"/></svg>
                Beri Poin
            </button>
        </aside>
    </form>

    {{-- ===== Dialog konfirmasi ===== --}}
    <dialog class="tp-dialog" id="tpConfirm" aria-labelledby="tpConfirmJudul">
        <h3 id="tpConfirmJudul">Konfirmasi pemberian poin</h3>
        <p id="tpConfirmText"></p>
        <div class="tp-dialog-actions">
            <button type="button" class="tp-btn tp-btn--ghost" id="tpBatal">Batal</button>
            <button type="button" class="tp-btn" id="tpYa">Ya, beri poin</button>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/admin-tambah-point.js') }}"></script>
@endpush
