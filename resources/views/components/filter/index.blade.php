{{--
    Bar pencarian & filter standar SIAKAD. Pemakaian:

    <x-filter placeholder="Nama, NIM, atau email" :hasil="$mahasiswas">
        <x-filter.pilih name="status" label="Status" :pilihan="['Aktif' => 'Aktif', 'Cuti' => 'Cuti']" />
    </x-filter>

    Perilaku (lihat partials/_daftar_cerdas): mencari otomatis saat berhenti mengetik, filter pilihan langsung
    diterapkan, Esc mengosongkan pencarian, tombol "/" memfokuskan kotak cari, parameter kosong tidak ikut di URL.
    Pencarian di server memakai ->cariCerdas(): beberapa kata = semua kata harus cocok, "frasa" dicari utuh.
--}}
@props([
    'action' => null,
    'placeholder' => 'Cari...',
    'nama' => 'search',
    'hasil' => null,
    'pertahankan' => [],
    'abaikan' => [],
])
@php
    $action ??= url()->current();
    $kata = (string) request($nama, '');
    $abaikanSemua = array_merge($abaikan, $pertahankan);
    $jumlahAktif = \App\Support\DaftarCerdas::jumlahFilterAktif($abaikanSemua);
    $total = $hasil instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? $hasil->total()
        : ($hasil instanceof \Countable ? count($hasil) : null);
    $urlReset = $action . (collect(request()->only($pertahankan))->filter()->isNotEmpty() ? '?' . http_build_query(request()->only($pertahankan)) : '');
@endphp
<form method="GET" action="{{ $action }}" role="search" data-filter-bar {{ $attributes->class(['filter-bar', 'mb-3' => !str_contains((string) $attributes->get('class'), 'mb-')]) }}>
    @foreach ($pertahankan as $p)
        @if (request()->filled($p))
            <input type="hidden" name="{{ $p }}" value="{{ request($p) }}">
        @endif
    @endforeach
    @if (request()->filled('per_page'))
        <input type="hidden" name="per_page" value="{{ request('per_page') }}">
    @endif
    <div class="row g-2 align-items-center">
        <div class="col-12 col-md">
            <div class="input-group filter-bar-cari">
                <span class="input-group-text bg-white rounded-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="search" name="{{ $nama }}" value="{{ $kata }}" class="form-control rounded-0" placeholder="{{ $placeholder }}"
                       autocomplete="off" enterkeyhint="search" aria-label="{{ $placeholder }}" data-filter-cari>
                <span class="input-group-text bg-white rounded-0 text-muted d-none d-lg-flex filter-bar-tunggu" aria-hidden="true">
                    <span class="spinner-border spinner-border-sm d-none" role="status"></span><kbd class="filter-bar-kbd" title="Tekan / untuk mencari">/</kbd>
                </span>
            </div>
        </div>
        {{ $slot }}
        @if ($jumlahAktif > 0)
            <div class="col-auto">
                <a href="{{ $urlReset }}" class="btn btn-sm btn-link text-muted text-decoration-none px-1" title="Hapus semua pencarian & filter">
                    <i class="bi bi-x-circle"></i> Reset
                </a>
            </div>
        @endif
        <button type="submit" class="d-none" tabindex="-1">Cari</button>
    </div>
    @if ($jumlahAktif > 0 && $total !== null)
        <div class="small text-muted mt-2 filter-bar-ringkas" aria-live="polite">
            {{ number_format($total, 0, ',', '.') }} data ditemukan
            @if ($kata !== '')
                untuk <span class="text-dark fw-semibold">"{{ $kata }}"</span>
            @endif
            @if ($jumlahAktif - ($kata !== '' ? 1 : 0) > 0)
                · {{ $jumlahAktif - ($kata !== '' ? 1 : 0) }} filter aktif
            @endif
            @if ($total === 0 && $kata !== '')
                · coba kata yang lebih pendek atau periksa ejaannya
            @endif
        </div>
    @endif
</form>
