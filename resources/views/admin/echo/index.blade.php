@extends('layouts.app')

@section('content')
@php
    $warnaStatus = [
        'tayang'    => ['bg-success', 'TAYANG', 'bi-broadcast'],
        'terjadwal' => ['bg-info text-dark', 'TERJADWAL', 'bi-clock'],
        'berakhir'  => ['bg-secondary', 'BERAKHIR', 'bi-flag'],
        'nonaktif'  => ['bg-dark', 'NONAKTIF', 'bi-eye-slash'],
    ];
    $baru = session('echo_baru') ? $campaigns->firstWhere('id', session('echo_baru')) : null;
@endphp
<style>
    .echo-papan { background-color: #f1f5f9; background-image:
        linear-gradient(45deg, #e2e8f0 25%, transparent 25%), linear-gradient(-45deg, #e2e8f0 25%, transparent 25%),
        linear-gradient(45deg, transparent 75%, #e2e8f0 75%), linear-gradient(-45deg, transparent 75%, #e2e8f0 75%);
        background-size: 18px 18px; background-position: 0 0, 0 9px, 9px -9px, -9px 0; }
    .echo-kartu { transition: transform .2s ease, box-shadow .2s ease; }
    .echo-kartu:hover { transform: translateY(-3px); box-shadow: 0 .75rem 1.5rem rgba(15, 23, 42, .12) !important; }
    .echo-kartu .echo-pratinjau { height: 230px; }
    .echo-kartu .echo-pratinjau img { max-height: 206px; max-width: 92%; object-fit: contain; filter: drop-shadow(0 4px 10px rgba(15,23,42,.18)); }
</style>
<div class="container-fluid px-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 mt-3">
        <div>
            <h3 class="mb-0 text-dark fw-bold uppercase d-flex align-items-center gap-2"><i class="bi bi-soundwave"></i> Echo — Bingkai Foto Publik</h3>
            <span class="text-muted small uppercase">Campaign twibbon untuk pengunjung: pasang bingkai, unduh, dan bagikan. Foto pengunjung terhapus otomatis setelah 24 jam.</span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('echo.index', ['semua' => 1]) }}" target="_blank" class="btn btn-sm btn-outline-dark rounded-0 px-3 uppercase fw-bold small">
                <i class="bi bi-box-arrow-up-right me-1"></i> Lihat Halaman Publik
            </a>
            <a href="{{ route('admin.echo.create') }}" class="btn btn-sm btn-primary rounded-0 px-4 uppercase fw-bold small shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> Campaign Baru
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border rounded-0 shadow-sm mb-4 p-3 small fw-bold" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close rounded-0" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if ($baru)
        <div class="card border-0 shadow-sm rounded-0 border-start border-warning border-4 mb-4">
            <div class="card-body p-3 d-flex flex-wrap align-items-center gap-3">
                <div class="flex-grow-1">
                    <div class="fw-bold text-dark"><i class="bi bi-megaphone-fill text-warning me-1"></i> Campaign siap dibagikan!</div>
                    <div class="small text-muted">Sebarkan tautan ini di grup WhatsApp, Instagram, atau berita kampus.</div>
                </div>
                <div class="input-group" style="max-width: 460px;">
                    <input type="text" class="form-control rounded-0 font-monospace small bg-light" value="{{ route('echo.show', $baru->slug) }}" readonly>
                    <button class="btn btn-dark rounded-0 js-salin" type="button" data-tautan="{{ route('echo.show', $baru->slug) }}"><i class="bi bi-clipboard"></i> <span>Salin</span></button>
                    <a class="btn btn-outline-dark rounded-0" href="{{ route('echo.show', $baru->slug) }}" target="_blank"><i class="bi bi-box-arrow-up-right"></i></a>
                </div>
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 mb-4 bg-light">
        <div class="card-body p-3">
            <form action="{{ route('admin.echo.index') }}" method="GET" id="filterEcho">
                <div class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label text-dark small fw-bold uppercase mb-1">Cari Campaign</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white rounded-0"><i class="bi bi-search"></i></span>
                            <input type="text" class="form-control rounded-0" placeholder="Judul campaign..." name="search" value="{{ request('search') }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-dark small fw-bold uppercase mb-1">Status</label>
                        <select class="form-select rounded-0 small fw-bold" name="status" onchange="this.form.submit()">
                            <option value="">Semua status</option>
                            <option value="tayang" @selected(request('status') === 'tayang')>Sedang tayang</option>
                            <option value="terjadwal" @selected(request('status') === 'terjadwal')>Terjadwal</option>
                            <option value="berakhir" @selected(request('status') === 'berakhir')>Berakhir</option>
                            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-primary rounded-0 flex-grow-1 uppercase fw-bold small">Cari</button>
                        <a href="{{ route('admin.echo.index') }}" class="btn btn-outline-dark rounded-0 px-3" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($campaigns->isEmpty())
        <div class="card border-0 shadow-sm rounded-0 mb-5">
            <div class="card-body text-center py-5">
                <div class="display-5 text-secondary opacity-50 mb-2"><i class="bi bi-soundwave"></i></div>
                @if(request()->hasAny(['search', 'status']))
                    <div class="fw-bold text-dark">Tidak ada campaign yang cocok dengan filter.</div>
                    <a href="{{ route('admin.echo.index') }}" class="small">Tampilkan semua</a>
                @else
                    <div class="fw-bold text-dark mb-1">Belum ada campaign Echo</div>
                    <p class="text-muted small mb-3">Unggah bingkai PNG transparan (mis. untuk PMB, wisuda, atau dies natalis). Tombol <strong>echo.</strong> akan muncul otomatis di navbar situs saat ada campaign yang tayang.</p>
                    <a href="{{ route('admin.echo.create') }}" class="btn btn-primary rounded-0 px-4 fw-bold small uppercase"><i class="bi bi-plus-lg me-1"></i> Buat Campaign Pertama</a>
                @endif
            </div>
        </div>
    @else
        <div class="row g-4 mb-4">
            @foreach($campaigns as $c)
                @php [$kelasStatus, $labelStatus, $ikonStatus] = $warnaStatus[$c->status()]; @endphp
                <div class="col-sm-6 col-lg-4 col-xxl-3">
                    <div class="card echo-kartu h-100 border-0 shadow-sm rounded-0 {{ $baru && $baru->id === $c->id ? 'border border-warning border-2' : '' }}">
                        <div class="echo-pratinjau echo-papan d-flex align-items-center justify-content-center position-relative">
                            <img src="{{ $c->urlBingkai() }}" alt="Bingkai {{ $c->judul }}" loading="lazy">
                            <span class="badge {{ $kelasStatus }} rounded-0 position-absolute top-0 start-0 m-2 font-monospace" style="font-size:10px;"><i class="bi {{ $ikonStatus }} me-1"></i>{{ $labelStatus }}</span>
                            <span class="badge bg-white text-dark border rounded-0 position-absolute top-0 end-0 m-2 font-monospace" style="font-size:10px;">{{ $c->rasio }} · {{ $c->lebar() }}×{{ $c->tinggi() }}</span>
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <div class="fw-bold text-dark mb-1 lh-sm">{{ $c->judul }}</div>
                            <div class="small text-muted font-monospace mb-2 text-truncate">/echo/{{ $c->slug }}</div>
                            <div class="small text-muted mb-3">
                                <i class="bi bi-calendar3 me-1"></i>
                                @if($c->mulai || $c->selesai)
                                    {{ $c->mulai ? $c->mulai->translatedFormat('d M Y H:i') : 'Sekarang' }} – {{ $c->selesai ? $c->selesai->translatedFormat('d M Y H:i') : 'tanpa batas' }}
                                @else
                                    Tanpa batas waktu
                                @endif
                            </div>
                            <div class="mt-auto d-flex flex-wrap gap-1">
                                <a href="{{ route('echo.show', $c->slug) }}" target="_blank" class="btn btn-sm btn-dark rounded-0 flex-grow-1" title="Buka halaman publik">
                                    <i class="bi bi-box-arrow-up-right"></i> {{ $c->sedangTayang() ? 'Buka' : 'Pratinjau' }}
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-dark rounded-0 js-salin" data-tautan="{{ route('echo.show', $c->slug) }}" title="Salin tautan">
                                    <i class="bi bi-link-45deg"></i> <span>Salin</span>
                                </button>
                                <a href="{{ route('admin.echo.edit', $c) }}" class="btn btn-sm btn-outline-dark rounded-0" title="Ubah"><i class="bi bi-pencil-square"></i></a>
                                <form action="{{ route('admin.echo.toggle', $c) }}" method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-dark rounded-0" title="{{ $c->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        <i class="bi {{ $c->is_aktif ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                    </button>
                                </form>
                                <form action="{{ route('admin.echo.destroy', $c) }}" method="POST" class="d-inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Hapus campaign "' . $c->judul . '"? Bingkai dan seluruh foto hasil pengunjung yang masih tersimpan ikut terhapus permanen.') }});">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-0" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        @if($campaigns->hasPages())
            <div class="d-flex justify-content-center mb-5">{{ $campaigns->links() }}</div>
        @endif
    @endif
</div>

<script>
    document.querySelectorAll('.js-salin').forEach(function (b) {
        b.addEventListener('click', function () {
            var t = b.dataset.tautan, label = b.querySelector('span');
            var selesai = function () { if (label) { var a = label.textContent; label.textContent = 'Tersalin!'; setTimeout(function () { label.textContent = a; }, 1600); } };
            if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(t).then(selesai); return; }
            var ta = document.createElement('textarea'); ta.value = t; document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); selesai(); } catch (e) {} document.body.removeChild(ta);
        });
    });
</script>
@endsection
