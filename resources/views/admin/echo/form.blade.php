@extends('layouts.app')

@section('content')
@php
    $ubah = $campaign->exists;
    $rasioKini = old('rasio', $campaign->rasio ?: '1:1');
    $ukuranJs = collect(\App\Models\EchoCampaign::UKURAN)->map(fn ($u) => ['w' => $u['lebar'], 'h' => $u['tinggi']]);
@endphp
<style>
    .echo-papan { background-color: #f8fafc; background-image:
        linear-gradient(45deg, #e2e8f0 25%, transparent 25%), linear-gradient(-45deg, #e2e8f0 25%, transparent 25%),
        linear-gradient(45deg, transparent 75%, #e2e8f0 75%), linear-gradient(-45deg, transparent 75%, #e2e8f0 75%);
        background-size: 20px 20px; background-position: 0 0, 0 10px, 10px -10px, -10px 0; }
    .rasio-pilih input { position: absolute; opacity: 0; pointer-events: none; }
    .rasio-pilih label { cursor: pointer; border: 2px solid #dee2e6; transition: border-color .15s, background .15s, box-shadow .15s; height: 100%; }
    .rasio-pilih label:hover { border-color: #6c757d; }
    .rasio-pilih input:checked + label { border-color: #212529; background: #f8f9fa; box-shadow: 0 0 0 3px rgba(33,37,41,.12); }
    .rasio-pilih input:focus-visible + label { outline: 3px solid #f9a21b; outline-offset: 2px; }
    .rasio-bentuk { background: #212529; border-radius: 3px; margin: 0 auto 8px; }
    .zona-unggah { border: 2px dashed #adb5bd; cursor: pointer; transition: border-color .15s, background .15s; }
    .zona-unggah:hover, .zona-unggah.seret { border-color: #212529; background: #f8f9fa; }
    .zona-unggah.is-invalid { border-color: #dc3545; }
    #panggungPratinjau { position: relative; width: 100%; max-width: 380px; margin: 0 auto; overflow: hidden; box-shadow: 0 10px 30px -10px rgba(15,23,42,.35); transition: aspect-ratio .3s ease; }
    #panggungPratinjau > * { position: absolute; inset: 0; width: 100%; height: 100%; }
    #contohFoto { object-fit: cover; transition: opacity .2s; }
    #gambarBingkai { object-fit: fill; }
    .pratinjau-lekat { position: sticky; top: 90px; }
</style>

<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <div>
            <h3 class="mb-0 text-dark fw-bold uppercase d-flex align-items-center gap-2"><i class="bi bi-soundwave"></i> {{ $ubah ? 'Ubah Campaign Echo' : 'Campaign Echo Baru' }}</h3>
            <span class="text-muted small uppercase">Bingkai PNG transparan yang dipasang pengunjung di atas foto mereka</span>
        </div>
        <a href="{{ route('admin.echo.index') }}" class="btn btn-outline-dark btn-sm rounded-0 px-3 uppercase fw-bold small">Kembali</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger rounded-0 border shadow-sm small mb-4">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Periksa kembali isian berikut:</div>
            <ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ $ubah ? route('admin.echo.update', $campaign) : route('admin.echo.store') }}" method="POST" enctype="multipart/form-data" id="formEcho" novalidate>
        @csrf
        @if($ubah) @method('PUT') @endif

        <div class="row g-4 mb-5">
            <div class="col-lg-7">
                {{-- 1. Identitas --}}
                <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 mb-4">
                    <div class="card-header bg-white py-3 rounded-0 uppercase fw-bold small text-dark"><span class="badge bg-dark rounded-0 me-2">1</span> Identitas Campaign</div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label for="judul" class="form-label small fw-bold uppercase">Judul <span class="text-danger">*</span></label>
                            <input type="text" class="form-control rounded-0 @error('judul') is-invalid @enderror" id="judul" name="judul" value="{{ old('judul', $campaign->judul) }}" maxlength="150" placeholder="mis. Saya Siap Kuliah di {{ \App\Models\Pengaturan::get('singkatan_kampus', 'STT GPI Papua') }} 2027" required autofocus>
                            @error('judul')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="slug" class="form-label small fw-bold uppercase">Alamat Tautan</label>
                            <div class="input-group">
                                <span class="input-group-text rounded-0 bg-light small font-monospace text-muted">{{ preg_replace('#^https?://#', '', url('/echo')) }}/</span>
                                <input type="text" class="form-control rounded-0 font-monospace @error('slug') is-invalid @enderror" id="slug" name="slug" value="{{ old('slug', $campaign->slug) }}" maxlength="120" placeholder="otomatis-dari-judul" data-manual="{{ old('slug', $campaign->slug) ? '1' : '' }}">
                                @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-text">Dibuat otomatis dari judul. Pendek & mudah diketik lebih baik untuk dibagikan.</div>
                        </div>
                        <div>
                            <label for="deskripsi" class="form-label small fw-bold uppercase">Deskripsi Singkat</label>
                            <textarea class="form-control rounded-0 @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi" rows="2" maxlength="1000" placeholder="Ajakan singkat yang tampil di halaman bingkai dan pratinjau tautan.">{{ old('deskripsi', $campaign->deskripsi) }}</textarea>
                            @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                {{-- 2. Bingkai --}}
                <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 mb-4">
                    <div class="card-header bg-white py-3 rounded-0 uppercase fw-bold small text-dark"><span class="badge bg-dark rounded-0 me-2">2</span> Ukuran & Bingkai</div>
                    <div class="card-body p-4">
                        <label class="form-label small fw-bold uppercase">Ukuran Bingkai <span class="text-danger">*</span></label>
                        <div class="row g-2 mb-1">
                            @foreach(\App\Models\EchoCampaign::UKURAN as $r => $u)
                                @php $tinggiBentuk = (int) round(34 * $u['tinggi'] / $u['lebar']); @endphp
                                <div class="col-4 rasio-pilih">
                                    <input type="radio" name="rasio" id="rasio{{ $loop->index }}" value="{{ $r }}" @checked($rasioKini === $r)>
                                    <label for="rasio{{ $loop->index }}" class="d-block text-center p-2 p-md-3 rounded-0 bg-white">
                                        <div class="d-flex align-items-end justify-content-center" style="height: 62px;"><div class="rasio-bentuk" style="width: 34px; height: {{ $tinggiBentuk }}px;"></div></div>
                                        <div class="fw-bold text-dark small">{{ $u['label'] }} <span class="font-monospace">{{ $r }}</span></div>
                                        <div class="font-monospace text-muted" style="font-size: 11px;">{{ $u['lebar'] }}×{{ $u['tinggi'] }}</div>
                                        <div class="text-muted d-none d-md-block mt-1" style="font-size: 11px; line-height: 1.3;">{{ $u['guna'] }}</div>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <div class="form-text mb-3">Ukuran dipilih sesuai bingkai yang diunggah. Saat memilih berkas, ukuran akan disesuaikan otomatis.</div>

                        <label class="form-label small fw-bold uppercase">Berkas Bingkai (PNG transparan) @unless($ubah)<span class="text-danger">*</span>@endunless</label>
                        <label for="bingkai" id="zonaUnggah" class="zona-unggah d-block text-center p-4 rounded-0 bg-white @error('bingkai') is-invalid @enderror">
                            <i class="bi bi-cloud-arrow-up fs-2 text-secondary d-block mb-1"></i>
                            <span class="fw-bold text-dark d-block" id="zonaJudul">{{ $ubah ? 'Ganti bingkai (opsional)' : 'Klik atau seret bingkai PNG ke sini' }}</span>
                            <span class="small text-muted d-block" id="zonaInfo">Disarankan tepat <span class="js-ukuran-saran font-monospace">{{ \App\Models\EchoCampaign::UKURAN[$rasioKini]['lebar'] }}×{{ \App\Models\EchoCampaign::UKURAN[$rasioKini]['tinggi'] }}</span> piksel · maks. 8 MB</span>
                        </label>
                        <input type="file" class="d-none" id="bingkai" name="bingkai" accept="image/png">
                        @error('bingkai')<div class="text-danger small mt-2"><i class="bi bi-x-circle me-1"></i>{{ $message }}</div>@enderror
                        <div id="cekBingkai" class="small mt-2"></div>

                        <div class="bg-light border p-3 mt-3 small text-muted">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-lightbulb me-1"></i> Tips bingkai yang bagus</div>
                            Biarkan area tengah transparan untuk wajah, letakkan logo & teks di tepi, dan hindari teks terlalu kecil karena gambar sering dilihat di HP.
                        </div>
                    </div>
                </div>

                {{-- 3. Caption & jadwal --}}
                <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4">
                    <div class="card-header bg-white py-3 rounded-0 uppercase fw-bold small text-dark"><span class="badge bg-dark rounded-0 me-2">3</span> Caption & Jadwal Tayang</div>
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label for="caption" class="form-label small fw-bold uppercase d-flex justify-content-between">
                                <span>Caption Siap Salin</span><span class="text-muted font-monospace fw-normal" id="hitungCaption">0/2200</span>
                            </label>
                            <textarea class="form-control rounded-0 @error('caption') is-invalid @enderror" id="caption" name="caption" rows="4" maxlength="2200" placeholder="Saya siap menjadi bagian dari keluarga besar kampus! Yuk pasang bingkaimu juga.&#10;&#10;#PMB2027 #KampusKu">{{ old('caption', $campaign->caption) }}</textarea>
                            @error('caption')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Pengunjung tinggal menekan "Salin caption" lalu tempel di Instagram/WhatsApp. Sertakan tagar campaign.</div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="mulai" class="form-label small fw-bold uppercase">Mulai Tayang</label>
                                <input type="datetime-local" class="form-control rounded-0 @error('mulai') is-invalid @enderror" id="mulai" name="mulai" value="{{ old('mulai', optional($campaign->mulai)->format('Y-m-d\TH:i')) }}">
                                <div class="form-text">Kosongkan = langsung tayang.</div>
                                @error('mulai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="selesai" class="form-label small fw-bold uppercase">Selesai Tayang</label>
                                <input type="datetime-local" class="form-control rounded-0 @error('selesai') is-invalid @enderror" id="selesai" name="selesai" value="{{ old('selesai', optional($campaign->selesai)->format('Y-m-d\TH:i')) }}">
                                <div class="form-text">Kosongkan = tanpa batas.</div>
                                @error('selesai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="bg-light p-3 border mt-3">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_aktif" name="is_aktif" value="1" @checked(old('is_aktif', $ubah ? $campaign->is_aktif : true))>
                                <label class="form-check-label fw-bold small ms-1" for="is_aktif">Aktifkan campaign <span class="fw-normal text-muted">— tombol <strong>echo.</strong> muncul di navbar situs selama ada campaign yang tayang</span></label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pratinjau langsung --}}
            <div class="col-lg-5">
                <div class="pratinjau-lekat">
                    <div class="card border-0 shadow-sm rounded-0 border-top border-warning border-4">
                        <div class="card-header bg-white py-3 rounded-0 d-flex justify-content-between align-items-center">
                            <span class="uppercase fw-bold small text-dark"><i class="bi bi-eye me-1"></i> Pratinjau Langsung</span>
                            <div class="form-check form-switch mb-0 small">
                                <input class="form-check-input" type="checkbox" id="tampilContoh" checked>
                                <label class="form-check-label" for="tampilContoh">Contoh foto</label>
                            </div>
                        </div>
                        <div class="card-body p-4 bg-light">
                            <div id="panggungPratinjau" class="echo-papan" style="aspect-ratio: {{ str_replace(':', ' / ', $rasioKini) }};">
                                <svg id="contohFoto" viewBox="0 0 100 100" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                                    <defs><linearGradient id="lg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#cbd5e1"/><stop offset="1" stop-color="#94a3b8"/></linearGradient></defs>
                                    <rect width="100" height="100" fill="url(#lg)"/>
                                    <circle cx="50" cy="42" r="14" fill="#64748b"/>
                                    <ellipse cx="50" cy="86" rx="31" ry="24" fill="#64748b"/>
                                </svg>
                                <img id="gambarBingkai" src="{{ $ubah ? $campaign->urlBingkai() : '' }}" alt="" @if(!$ubah) hidden @endif>
                                <div id="kosongPratinjau" class="{{ $ubah ? 'd-none' : 'd-flex' }} flex-column align-items-center justify-content-center text-center text-muted small p-4" style="background: rgba(248,250,252,.55);">
                                    <i class="bi bi-image fs-1 opacity-50"></i>Bingkai akan tampil di sini
                                </div>
                            </div>
                            <div class="text-center small text-muted mt-3" id="infoPratinjau">Kanvas hasil: <span class="js-ukuran-saran font-monospace">{{ \App\Models\EchoCampaign::UKURAN[$rasioKini]['lebar'] }}×{{ \App\Models\EchoCampaign::UKURAN[$rasioKini]['tinggi'] }}</span> px</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-3">
                        <a href="{{ route('admin.echo.index') }}" class="btn btn-sm btn-outline-dark rounded-0 px-4 uppercase fw-bold small">Batal</a>
                        <button type="submit" class="btn btn-sm btn-primary rounded-0 px-5 uppercase fw-bold small shadow-sm" id="tombolSimpan">
                            <span class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>
                            {{ $ubah ? 'Simpan Perubahan' : 'Terbitkan Campaign' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    var UKURAN = @json($ukuranJs);
    var form = document.getElementById('formEcho');
    var judul = document.getElementById('judul'), slug = document.getElementById('slug');
    var berkas = document.getElementById('bingkai'), zona = document.getElementById('zonaUnggah');
    var cek = document.getElementById('cekBingkai'), panggung = document.getElementById('panggungPratinjau');
    var gBingkai = document.getElementById('gambarBingkai'), kosong = document.getElementById('kosongPratinjau');
    var rasioRadio = form.querySelectorAll('input[name="rasio"]');
    var dimensiBerkas = null;

    // --- slug otomatis
    var keSlug = function (s) {
        return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9\s-]/g, '')
            .trim().replace(/[\s_-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80);
    };
    judul.addEventListener('input', function () { if (!slug.dataset.manual) slug.value = keSlug(judul.value); });
    slug.addEventListener('input', function () { slug.dataset.manual = slug.value ? '1' : ''; });
    slug.addEventListener('blur', function () { slug.value = keSlug(slug.value); });

    // --- caption counter
    var cap = document.getElementById('caption'), hitung = document.getElementById('hitungCaption');
    var perbaruiHitung = function () { hitung.textContent = cap.value.length + '/2200'; };
    cap.addEventListener('input', perbaruiHitung); perbaruiHitung();

    // --- rasio
    var rasioDipilih = function () { var r = form.querySelector('input[name="rasio"]:checked'); return r ? r.value : '1:1'; };
    var terapkanRasio = function () {
        var r = rasioDipilih(), u = UKURAN[r];
        panggung.style.aspectRatio = u.w + ' / ' + u.h;
        document.querySelectorAll('.js-ukuran-saran').forEach(function (el) { el.textContent = u.w + '×' + u.h; });
        periksa();
    };
    rasioRadio.forEach(function (el) { el.addEventListener('change', terapkanRasio); });

    var tebakRasio = function (w, h) {
        for (var r in UKURAN) { if (Math.abs(w / h - UKURAN[r].w / UKURAN[r].h) <= 0.012) return r; }
        return null;
    };

    var tulis = function (jenis, html) {
        var warna = { ok: 'text-success', peringatan: 'text-warning-emphasis', galat: 'text-danger' }[jenis];
        var ikon = { ok: 'bi-check-circle-fill', peringatan: 'bi-exclamation-triangle-fill', galat: 'bi-x-circle-fill' }[jenis];
        cek.innerHTML = '<div class="' + warna + ' fw-semibold"><i class="bi ' + ikon + ' me-1"></i>' + html + '</div>';
    };

    // --- periksa berkas di browser (rasio, resolusi, transparansi)
    function periksa() {
        if (!dimensiBerkas) {
            @if($ubah)
            if (rasioDipilih() !== @json($campaign->rasio)) {
                tulis('peringatan', 'Ukuran diganti — unggah bingkai baru berukuran ' + UKURAN[rasioDipilih()].w + '×' + UKURAN[rasioDipilih()].h + ' px.');
            } else { cek.innerHTML = ''; }
            @endif
            return;
        }
        var d = dimensiBerkas, r = rasioDipilih(), u = UKURAN[r];
        zona.classList.remove('is-invalid');
        if (Math.abs(d.w / d.h - u.w / u.h) > 0.012) {
            zona.classList.add('is-invalid');
            tulis('galat', 'Bingkai ' + d.w + '×' + d.h + ' tidak sesuai rasio ' + r + '.');
            return;
        }
        if (d.w < 600) { tulis('galat', 'Resolusi terlalu kecil (' + d.w + '×' + d.h + ').'); zona.classList.add('is-invalid'); return; }
        if (!d.transparan) { tulis('galat', 'PNG ini tidak punya area transparan — foto pengunjung akan tertutup penuh.'); zona.classList.add('is-invalid'); return; }
        if (d.w !== u.w || d.h !== u.h) {
            tulis('peringatan', 'Rasio cocok (' + d.w + '×' + d.h + '). Bingkai akan disesuaikan otomatis ke ' + u.w + '×' + u.h + ' px.');
            return;
        }
        tulis('ok', 'Bingkai cocok: ' + d.w + '×' + d.h + ' px, transparan, rasio ' + r + '.');
    }

    function pakaiBerkas(f) {
        if (!f) return;
        if (f.type !== 'image/png') { tulis('galat', 'Berkas harus PNG.'); zona.classList.add('is-invalid'); return; }
        if (f.size > 8 * 1024 * 1024) { tulis('galat', 'Ukuran berkas melebihi 8 MB.'); zona.classList.add('is-invalid'); return; }
        var url = URL.createObjectURL(f), img = new Image();
        img.onload = function () {
            // cek transparansi: cari piksel beralfa < 250 pada sampel kanvas kecil
            var c = document.createElement('canvas'), s = Math.min(1, 300 / Math.max(img.width, img.height));
            c.width = Math.max(1, Math.round(img.width * s)); c.height = Math.max(1, Math.round(img.height * s));
            var ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0, c.width, c.height);
            var data = ctx.getImageData(0, 0, c.width, c.height).data, transparan = false;
            for (var i = 3; i < data.length; i += 4) { if (data[i] < 250) { transparan = true; break; } }
            dimensiBerkas = { w: img.width, h: img.height, transparan: transparan };

            var tebak = tebakRasio(img.width, img.height);
            if (tebak && tebak !== rasioDipilih()) {
                form.querySelector('input[name="rasio"][value="' + tebak + '"]').checked = true;
            }
            gBingkai.src = url; gBingkai.hidden = false; kosong.classList.remove('d-flex'); kosong.classList.add('d-none');
            document.getElementById('zonaJudul').textContent = f.name;
            document.getElementById('zonaInfo').textContent = img.width + '×' + img.height + ' px · ' + (f.size / 1024 < 1024 ? Math.round(f.size / 1024) + ' KB' : (f.size / 1048576).toFixed(1) + ' MB') + ' · klik untuk ganti';
            terapkanRasio();
            if (tebak && tebak !== '{{ $rasioKini }}') {
                cek.insertAdjacentHTML('beforeend', '<div class="text-muted mt-1"><i class="bi bi-magic me-1"></i>Ukuran otomatis disesuaikan ke ' + tebak + ' mengikuti bingkai.</div>');
            }
        };
        img.onerror = function () { tulis('galat', 'Berkas PNG tidak dapat dibaca.'); };
        img.src = url;
    }

    berkas.addEventListener('change', function () { pakaiBerkas(berkas.files[0]); });
    ['dragenter', 'dragover'].forEach(function (ev) { zona.addEventListener(ev, function (e) { e.preventDefault(); zona.classList.add('seret'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { zona.addEventListener(ev, function (e) { e.preventDefault(); zona.classList.remove('seret'); }); });
    zona.addEventListener('drop', function (e) {
        var f = e.dataTransfer.files[0]; if (!f) return;
        var dt = new DataTransfer(); dt.items.add(f); berkas.files = dt.files; pakaiBerkas(f);
    });

    document.getElementById('tampilContoh').addEventListener('change', function () {
        document.getElementById('contohFoto').style.opacity = this.checked ? 1 : 0;
    });

    form.addEventListener('submit', function (e) {
        if (zona.classList.contains('is-invalid') && dimensiBerkas) {
            e.preventDefault(); cek.scrollIntoView({ behavior: 'smooth', block: 'center' }); return;
        }
        var t = document.getElementById('tombolSimpan'); t.disabled = true; t.querySelector('.spinner-border').classList.remove('d-none');
    });
})();
</script>
@endsection
