{{--
    Paginasi standar SIAKAD (Bootstrap 5): berbahasa Indonesia, ringkas di HP (halaman pertama, terakhir,
    dan ±1 di sekitar halaman aktif), MEMPERTAHANKAN filter/pencarian di URL saat berpindah halaman, dan
    menyediakan pilihan jumlah baris per halaman (dibaca App\Support\DaftarCerdas lewat ->halaman()).
--}}
@php
    $pilihanPer = \App\Support\DaftarCerdas::pilihan($paginator->perPage());
    $tampilkan = $paginator->hasPages() || $paginator->total() > min($pilihanPer);
@endphp
@if ($tampilkan)
    @php
        $paginator->appends(collect(request()->query())->except($paginator->getPageName())->all());
        $kini = $paginator->currentPage();
        $akhir = $paginator->lastPage();
        $halaman = collect([1, $akhir, $kini - 1, $kini, $kini + 1])->filter(fn ($p) => $p >= 1 && $p <= $akhir)->unique()->sort()->values();
    @endphp
    <nav class="siakad-paginasi d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 w-100 mt-2" aria-label="Navigasi halaman">
        <div class="d-flex align-items-center gap-2 flex-wrap justify-content-center">
            <small class="text-muted font-monospace">
                Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ number_format($paginator->total(), 0, ',', '.') }} data
            </small>
            <label class="d-inline-flex align-items-center gap-1 small text-muted mb-0">
                <select class="form-select form-select-sm rounded-0 py-0 ps-2 pe-4 w-auto" style="font-size: 12px;" aria-label="Jumlah baris per halaman"
                        onchange="window.location.href = this.value">
                    @foreach ($pilihanPer as $n)
                        <option value="{{ request()->fullUrlWithQuery(['per_page' => $n, $paginator->getPageName() => null]) }}" @selected($n === $paginator->perPage())>{{ $n }}</option>
                    @endforeach
                </select>
                <span>per halaman</span>
            </label>
        </div>
        @if ($paginator->hasPages())
            <ul class="pagination pagination-sm mb-0 flex-wrap justify-content-center">
                <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $paginator->onFirstPage() ? '#' : $paginator->previousPageUrl() }}" aria-label="Sebelumnya" @if($paginator->onFirstPage()) tabindex="-1" aria-disabled="true" @endif>&lsaquo;</a>
                </li>
                @foreach ($halaman as $i => $p)
                    @if ($i > 0 && $p - $halaman[$i - 1] > 1)
                        <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                    @endif
                    <li class="page-item {{ $p === $kini ? 'active' : '' }}" @if($p === $kini) aria-current="page" @endif>
                        @if ($p === $kini)
                            <span class="page-link">{{ $p }}</span>
                        @else
                            <a class="page-link" href="{{ $paginator->url($p) }}">{{ $p }}</a>
                        @endif
                    </li>
                @endforeach
                <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                    <a class="page-link" href="{{ $paginator->hasMorePages() ? $paginator->nextPageUrl() : '#' }}" aria-label="Berikutnya" @unless($paginator->hasMorePages()) tabindex="-1" aria-disabled="true" @endunless>&rsaquo;</a>
                </li>
            </ul>
        @endif
    </nav>
@endif
