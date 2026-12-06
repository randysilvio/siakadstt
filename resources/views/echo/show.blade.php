<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    @include('echo._kepala', ['judulHalaman' => $campaign->judul])
    @include('partials._meta_sosial', [
        'judul' => $campaign->judul . ' — Pasang bingkaimu!',
        'deskripsi' => $campaign->deskripsi ?: 'Pasang bingkai ' . $campaign->judul . ' di fotomu lalu bagikan. Gratis, tanpa daftar.',
        'gambar' => \App\Support\EchoGambar::ogCampaign($campaign),
        'tautan' => route('echo.show', $campaign->slug),
    ])
    @if($pratinjauAdmin)<meta name="robots" content="noindex">@endif
    <link rel="preload" as="image" href="{{ $campaign->urlBingkai() }}">
    <style>
        #panggung { touch-action: none; user-select: none; -webkit-user-select: none; cursor: grab; }
        #panggung.menyeret { cursor: grabbing; }
        #panggung:focus-visible { outline: 4px solid #f9a21b; outline-offset: 4px; }
        #panggung.seret-berkas::after { content: ""; position: absolute; inset: 0; border: 4px dashed #f9a21b; background: rgba(249, 162, 27, .12); border-radius: inherit; }
        .papan-catur { background-color: #fff; background-image:
            linear-gradient(45deg, #f1f5f9 25%, transparent 25%), linear-gradient(-45deg, #f1f5f9 25%, transparent 25%),
            linear-gradient(45deg, transparent 75%, #f1f5f9 75%), linear-gradient(-45deg, transparent 75%, #f1f5f9 75%);
            background-size: 22px 22px; background-position: 0 0, 0 11px, 11px -11px, -11px 0; }
        input[type=range].geser { -webkit-appearance: none; appearance: none; height: 6px; border-radius: 99px; background: linear-gradient(to right, var(--pub-primary) var(--isi, 50%), #e2e8f0 var(--isi, 50%)); outline: none; }
        input[type=range].geser::-webkit-slider-thumb { -webkit-appearance: none; width: 22px; height: 22px; border-radius: 50%; background: #fff; border: 3px solid var(--pub-primary); box-shadow: 0 2px 6px rgba(15, 23, 42, .25); cursor: pointer; }
        input[type=range].geser::-moz-range-thumb { width: 18px; height: 18px; border-radius: 50%; background: #fff; border: 3px solid var(--pub-primary); cursor: pointer; }
        input[type=range].geser:focus-visible::-webkit-slider-thumb { box-shadow: 0 0 0 4px rgba(249, 162, 27, .5); }
        .tombol-alat { display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 10px 4px; border-radius: 12px; border: 1px solid #e2e8f0; background: #fff; font-size: 11px; font-weight: 600; color: #334155; transition: all .15s; }
        .tombol-alat:hover:not(:disabled) { border-color: var(--pub-primary); color: var(--pub-primary); background: #f8fafc; }
        .tombol-alat:disabled { opacity: .4; cursor: not-allowed; }
        .tombol-alat.aktif { border-color: var(--pub-primary); background: var(--pub-primary); color: #fff; }
        .tombol-alat i { font-size: 15px; }
        .langkah { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 700; color: #94a3b8; }
        .langkah .bulat { width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid currentColor; font-size: 11px; transition: all .3s; }
        .langkah.aktif { color: var(--pub-primary); }
        .langkah.aktif .bulat { background: var(--pub-primary); border-color: var(--pub-primary); color: #fff; box-shadow: 0 0 0 4px rgba(15, 23, 42, .08); }
        .langkah.selesai { color: #16a34a; }
        .langkah.selesai .bulat { background: #16a34a; border-color: #16a34a; color: #fff; }
        .riak-muat { position: relative; width: 84px; height: 84px; }
        .riak-muat span { position: absolute; inset: 0; border-radius: 50%; border: 3px solid #f9a21b; animation: riakMuat 1.8s cubic-bezier(.2, .6, .35, 1) infinite; opacity: 0; }
        .riak-muat span:nth-child(2) { animation-delay: .6s; } .riak-muat span:nth-child(3) { animation-delay: 1.2s; }
        @keyframes riakMuat { 0% { transform: scale(.3); opacity: 1; } 100% { transform: scale(1.2); opacity: 0; } }
        .petunjuk-gerak { animation: petunjuk 2.4s ease-in-out 3; }
        @keyframes petunjuk { 0%, 100% { transform: translate(-50%, 0); } 50% { transform: translate(-50%, -4px); } }
        @media (max-width: 1023px) { body.ada-foto { padding-bottom: calc(86px + env(safe-area-inset-bottom)); } }
    </style>
</head>
<body class="antialiased text-slate-800 flex flex-col min-h-screen bg-slate-50">
    @include('partials.public_navbar')

    @if($pratinjauAdmin)
        <div class="bg-amber-100 border-b border-amber-300 text-amber-900 text-sm">
            <div class="max-w-6xl mx-auto px-4 py-2.5 flex flex-wrap items-center gap-2">
                <i class="fa-solid fa-eye"></i>
                <strong>Mode pratinjau admin.</strong> Campaign ini belum/tidak tayang ({{ $campaign->status() }}), sehingga pengunjung belum bisa membukanya.
                <a href="{{ route('admin.echo.edit', $campaign) }}" class="underline font-semibold ml-auto">Ubah campaign</a>
            </div>
        </div>
    @endif

    <main class="flex-grow">
        <div class="max-w-6xl mx-auto px-4 pt-6 md:pt-10 pb-10">
            {{-- Judul --}}
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-6 echo-muncul">
                <div class="min-w-0">
                    <a href="{{ route('echo.index', ['semua' => 1]) }}" class="inline-flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-slate-900 mb-3">
                        @include('partials._echo_logo', ['ukuran' => 'sm']) <span class="hidden sm:inline">Semua bingkai</span>
                    </a>
                    <h1 class="font-display text-2xl md:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">{{ $campaign->judul }}</h1>
                    @if($campaign->deskripsi)
                        <p class="text-slate-500 mt-2 max-w-2xl">{{ $campaign->deskripsi }}</p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2 shrink-0">
                    <span class="text-xs font-semibold bg-white border border-slate-200 px-3 py-1.5 rounded-full text-slate-600"><i class="fa-regular fa-image mr-1"></i>{{ \App\Models\EchoCampaign::UKURAN[$campaign->rasio]['label'] }} {{ $campaign->rasio }}</span>
                    @if($campaign->selesai)
                        <span class="text-xs font-semibold bg-white border border-slate-200 px-3 py-1.5 rounded-full text-slate-600"><i class="fa-regular fa-clock mr-1"></i>Hingga {{ $campaign->selesai->translatedFormat('d M Y, H:i') }}</span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_380px] gap-6 lg:gap-8 items-start">
                {{-- Panggung editor --}}
                <section class="echo-muncul" style="animation-delay:.06s">
                    <div class="bg-white pub-radius border border-slate-200 p-3 sm:p-5 shadow-sm">
                        <div class="mx-auto relative" id="bingkaiLuar" style="aspect-ratio: {{ $campaign->lebar() }} / {{ $campaign->tinggi() }}; width: min(100%, calc(72vh * {{ $campaign->lebar() / $campaign->tinggi() }}));">
                            <div id="panggung" class="absolute inset-0 overflow-hidden rounded-lg papan-catur shadow-inner ring-1 ring-slate-200" tabindex="0" role="application"
                                 aria-label="Area atur foto. Seret untuk menggeser, gulir atau cubit untuk memperbesar. Tombol panah menggeser, plus dan minus memperbesar.">
                                <div id="siluet" class="absolute inset-0 echo-siluet opacity-60"></div>
                                <canvas id="kanvas" class="absolute inset-0 w-full h-full"></canvas>
                                <img id="bingkaiTampil" src="{{ $campaign->urlBingkai() }}" alt="" class="absolute inset-0 w-full h-full pointer-events-none" draggable="false">

                                {{-- Ajakan sebelum ada foto --}}
                                <div id="ajakan" class="absolute inset-0 flex items-center justify-center p-6">
                                    <div class="text-center bg-white/90 backdrop-blur-md rounded-2xl shadow-xl px-6 py-6 max-w-[290px] border border-white">
                                        <div class="w-14 h-14 rounded-full echo-gradasi text-white mx-auto flex items-center justify-center text-xl shadow-lg mb-3"><i class="fa-solid fa-camera"></i></div>
                                        <div class="font-display font-bold text-slate-900">Pasang fotomu</div>
                                        <p class="text-xs text-slate-500 mt-1 mb-4">Seret foto ke sini, tempel (Ctrl+V), atau pilih dari perangkat.</p>
                                        <button type="button" class="js-pilih-foto echo-tombol-utama text-white font-bold text-sm px-5 py-2.5 rounded-full w-full"><i class="fa-solid fa-images mr-1.5"></i> Pilih foto</button>
                                    </div>
                                </div>

                                <div id="petunjuk" hidden class="petunjuk-gerak absolute left-1/2 bottom-3 -translate-x-1/2 bg-slate-900/75 backdrop-blur text-white text-[11px] font-semibold px-3 py-1.5 rounded-full whitespace-nowrap pointer-events-none">
                                    <i class="fa-solid fa-hand-pointer mr-1"></i> Seret untuk geser · cubit / gulir untuk zoom
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="text-center text-xs text-slate-400 mt-3"><i class="fa-solid fa-lock mr-1"></i> Foto diatur di perangkatmu. Saat dibagikan, foto disimpan {{ \App\Models\EchoHasil::MASA_BERLAKU_JAM }} jam lalu terhapus otomatis.</p>
                </section>

                {{-- Panel kendali --}}
                <aside class="bg-white pub-radius border border-slate-200 shadow-sm lg:sticky lg:top-24 echo-muncul" style="animation-delay:.12s">
                    <div class="px-5 pt-5 pb-4 border-b border-slate-100 flex items-center justify-between gap-1">
                        <div class="langkah aktif" data-langkah="1"><span class="bulat">1</span><span class="hidden sm:inline">Foto</span></div>
                        <div class="flex-1 h-px bg-slate-200"></div>
                        <div class="langkah" data-langkah="2"><span class="bulat">2</span><span class="hidden sm:inline">Atur</span></div>
                        <div class="flex-1 h-px bg-slate-200"></div>
                        <div class="langkah" data-langkah="3"><span class="bulat">3</span><span class="hidden sm:inline">Bagikan</span></div>
                    </div>

                    {{-- Sebelum ada foto --}}
                    <div id="panelAwal" class="p-5 space-y-3">
                        <button type="button" class="js-pilih-foto echo-tombol-utama w-full text-white font-bold py-3.5 rounded-xl flex items-center justify-center gap-2">
                            <i class="fa-solid fa-images"></i> Pilih foto dari galeri
                        </button>
                        <button type="button" id="tombolKamera" class="w-full bg-white border-2 border-slate-200 hover:border-slate-900 text-slate-800 font-bold py-3 rounded-xl flex items-center justify-center gap-2 transition">
                            <i class="fa-solid fa-camera"></i> Ambil foto dengan kamera
                        </button>
                        <ul class="text-xs text-slate-500 space-y-1.5 pt-2">
                            <li><i class="fa-solid fa-circle-check text-emerald-500 mr-1.5"></i>Gunakan foto yang terang dan wajah terlihat jelas</li>
                            <li><i class="fa-solid fa-circle-check text-emerald-500 mr-1.5"></i>JPG atau PNG, foto dari HP pun bisa</li>
                            <li><i class="fa-solid fa-circle-check text-emerald-500 mr-1.5"></i>Gratis & tanpa perlu login</li>
                        </ul>
                    </div>

                    {{-- Setelah ada foto --}}
                    <div id="panelAtur" class="p-5 space-y-5" hidden>
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="geserZoom" class="text-xs font-bold uppercase tracking-wider text-slate-500">Perbesar</label>
                                <span id="nilaiZoom" class="text-xs font-mono font-bold text-slate-700">100%</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <button type="button" class="w-8 h-8 rounded-full border border-slate-200 hover:border-slate-900 text-slate-600 shrink-0" data-zoom="-1" aria-label="Perkecil"><i class="fa-solid fa-minus text-xs"></i></button>
                                <input type="range" id="geserZoom" class="geser flex-1" min="0" max="1000" step="1" aria-label="Tingkat perbesaran">
                                <button type="button" class="w-8 h-8 rounded-full border border-slate-200 hover:border-slate-900 text-slate-600 shrink-0" data-zoom="1" aria-label="Perbesar"><i class="fa-solid fa-plus text-xs"></i></button>
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="geserPutar" class="text-xs font-bold uppercase tracking-wider text-slate-500">Putar</label>
                                <span id="nilaiPutar" class="text-xs font-mono font-bold text-slate-700">0°</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <button type="button" class="w-8 h-8 rounded-full border border-slate-200 hover:border-slate-900 text-slate-600 shrink-0" data-putar="-90" aria-label="Putar 90° kiri"><i class="fa-solid fa-rotate-left text-xs"></i></button>
                                <input type="range" id="geserPutar" class="geser flex-1" min="-180" max="180" step="1" value="0" aria-label="Sudut putar">
                                <button type="button" class="w-8 h-8 rounded-full border border-slate-200 hover:border-slate-900 text-slate-600 shrink-0" data-putar="90" aria-label="Putar 90° kanan"><i class="fa-solid fa-rotate-right text-xs"></i></button>
                            </div>
                        </div>
                        <div class="grid grid-cols-4 gap-2">
                            <button type="button" class="tombol-alat" id="alatCermin" aria-pressed="false"><i class="fa-solid fa-left-right"></i>Cermin</button>
                            <button type="button" class="tombol-alat" id="alatTengah"><i class="fa-solid fa-crosshairs"></i>Tengah</button>
                            <button type="button" class="tombol-alat" id="alatReset"><i class="fa-solid fa-arrows-rotate"></i>Reset</button>
                            <button type="button" class="tombol-alat js-pilih-foto"><i class="fa-solid fa-image"></i>Ganti</button>
                        </div>
                        <div class="hidden lg:block space-y-2.5 pt-1">
                            <button type="button" class="js-selesai echo-tombol-utama w-full text-white font-bold py-3.5 rounded-xl flex items-center justify-center gap-2 text-[15px]">
                                <i class="fa-solid fa-share-nodes"></i> Selesai & Bagikan
                            </button>
                            <button type="button" class="js-unduh w-full bg-white border-2 border-slate-200 hover:border-slate-900 text-slate-800 font-bold py-3 rounded-xl flex items-center justify-center gap-2 transition">
                                <i class="fa-solid fa-download"></i> Unduh saja
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-400 text-center hidden lg:block">Pintasan: panah = geser · + / − = zoom · [ ] = putar · klik ganda = reset</p>
                    </div>
                </aside>
            </div>

            @if($lainnya->isNotEmpty())
                <section class="mt-14">
                    <h2 class="font-display font-bold text-lg text-slate-900 mb-4">Bingkai lainnya</h2>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                        @foreach($lainnya as $c)
                            @include('echo._kartu', ['c' => $c, 'ringkas' => true])
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </main>

    {{-- Bilah aksi bawah (HP) --}}
    <div id="bilahBawah" hidden class="lg:hidden fixed inset-x-0 bottom-0 z-40 bg-white/95 backdrop-blur border-t border-slate-200 px-4 pt-3 shadow-[0_-8px_24px_-12px_rgba(15,23,42,.25)]" style="padding-bottom: calc(12px + env(safe-area-inset-bottom));">
        <div class="flex gap-2 max-w-xl mx-auto">
            <button type="button" class="js-unduh w-14 shrink-0 bg-white border-2 border-slate-200 text-slate-800 rounded-xl flex items-center justify-center" aria-label="Unduh saja"><i class="fa-solid fa-download"></i></button>
            <button type="button" class="js-selesai echo-tombol-utama flex-1 text-white font-bold py-3.5 rounded-xl flex items-center justify-center gap-2"><i class="fa-solid fa-share-nodes"></i> Selesai & Bagikan</button>
        </div>
    </div>

    {{-- Layar proses --}}
    <div id="layarProses" hidden class="fixed inset-0 z-[80] bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-6">
        <div class="bg-white rounded-3xl shadow-2xl p-8 text-center max-w-xs w-full">
            <div class="riak-muat mx-auto mb-4"><span></span><span></span><span></span>
                <div class="absolute inset-0 flex items-center justify-center">@include('partials._echo_logo', ['ukuran' => 'sm'])</div>
            </div>
            <div class="font-display font-bold text-slate-900" id="prosesJudul">Menyiapkan fotomu…</div>
            <div class="text-xs text-slate-500 mt-1" id="prosesKet">Sebentar, sedang menggabungkan bingkai</div>
            <div class="h-1.5 bg-slate-100 rounded-full mt-4 overflow-hidden"><div id="prosesBatang" class="h-full bg-echo-emas rounded-full transition-all duration-200" style="width: 5%"></div></div>
        </div>
    </div>

    <div id="toast" class="echo-toast bg-slate-900 text-white text-sm font-semibold px-4 py-3 rounded-xl shadow-2xl max-w-[92vw]" role="status" aria-live="polite"></div>

    <input type="file" id="inputFoto" accept="image/*" hidden>
    <input type="file" id="inputKamera" accept="image/*" capture="user" hidden>

    @include('partials.public_footer')

<script>
(function () {
    'use strict';
    var CFG = {
        lebar: {{ $campaign->lebar() }}, tinggi: {{ $campaign->tinggi() }},
        bingkai: @json($campaign->urlBingkai()),
        kirim: @json(route('echo.store', $campaign->slug)),
        namaBerkas: @json('echo-' . $campaign->slug . '.jpg'),
        csrf: document.querySelector('meta[name="csrf-token"]').content,
        pesanAwal: @json(session('echo_pesan'))
    };
    var ZOOM_MIN = 0.3, ZOOM_MAX = 6;

    var $ = function (id) { return document.getElementById(id); };
    var panggung = $('panggung'), kanvas = $('kanvas'), ctx = kanvas.getContext('2d');
    var geserZoom = $('geserZoom'), geserPutar = $('geserPutar');
    var bingkai = new Image(), foto = null;
    var st = { zoom: 1, putar: 0, cermin: false, x: 0, y: 0 };
    var sibuk = false, jadwal = 0;

    bingkai.src = CFG.bingkai;

    // ---------- util
    var toastT;
    function toast(pesan, galat) {
        var t = $('toast');
        t.innerHTML = (galat ? '<i class="fa-solid fa-circle-exclamation text-amber-400 mr-2"></i>' : '<i class="fa-solid fa-circle-check text-emerald-400 mr-2"></i>') + pesan;
        t.classList.add('tampil'); clearTimeout(toastT);
        toastT = setTimeout(function () { t.classList.remove('tampil'); }, galat ? 5200 : 2600);
    }
    function batas(v, a, b) { return Math.min(b, Math.max(a, v)); }
    function skalaDasar() { return foto ? Math.max(CFG.lebar / foto.width, CFG.tinggi / foto.height) : 1; }
    function zoomKeGeser(z) { return Math.round(1000 * Math.log(z / ZOOM_MIN) / Math.log(ZOOM_MAX / ZOOM_MIN)); }
    function geserKeZoom(v) { return ZOOM_MIN * Math.pow(ZOOM_MAX / ZOOM_MIN, v / 1000); }
    function setLangkah(n) {
        document.querySelectorAll('.langkah').forEach(function (el) {
            var k = +el.dataset.langkah;
            el.classList.toggle('aktif', k === n); el.classList.toggle('selesai', k < n);
            el.querySelector('.bulat').innerHTML = k < n ? '<i class="fa-solid fa-check"></i>' : k;
        });
    }

    // ---------- gambar
    // denganBingkai: true saat ekspor; di layar bingkai ditampilkan oleh <img> di atas kanvas
    function gambar(c, W, H, denganBingkai) {
        var k = W / CFG.lebar;
        c.clearRect(0, 0, W, H);
        if (foto || denganBingkai) { c.fillStyle = '#ffffff'; c.fillRect(0, 0, W, H); } // area kosong = putih, sama seperti hasil
        if (foto) {
            var s = skalaDasar() * st.zoom * k;
            c.save();
            c.translate(W / 2 + st.x * k, H / 2 + st.y * k);
            c.rotate(st.putar * Math.PI / 180);
            c.scale(st.cermin ? -1 : 1, 1);
            c.imageSmoothingQuality = 'high';
            c.drawImage(foto, -foto.width * s / 2, -foto.height * s / 2, foto.width * s, foto.height * s);
            c.restore();
        }
        if (denganBingkai && bingkai.complete && bingkai.naturalWidth) { c.drawImage(bingkai, 0, 0, W, H); }
    }
    function ukurKanvas() {
        var r = panggung.getBoundingClientRect(), dpr = Math.min(window.devicePixelRatio || 1, 2);
        kanvas.width = Math.max(1, Math.round(r.width * dpr)); kanvas.height = Math.max(1, Math.round(r.height * dpr));
        render();
    }
    function render() {
        if (jadwal) return;
        jadwal = requestAnimationFrame(function () { jadwal = 0; gambar(ctx, kanvas.width, kanvas.height, false); });
        perbaruiKendali();
    }
    function perbaruiKendali() {
        geserZoom.value = zoomKeGeser(st.zoom);
        geserZoom.style.setProperty('--isi', (geserZoom.value / 10) + '%');
        $('nilaiZoom').textContent = Math.round(st.zoom * 100) + '%';
        var p = ((st.putar + 540) % 360) - 180;
        geserPutar.value = p;
        geserPutar.style.setProperty('--isi', ((p + 180) / 3.6) + '%');
        $('nilaiPutar').textContent = Math.round(p) + '°';
        $('alatCermin').classList.toggle('aktif', st.cermin);
        $('alatCermin').setAttribute('aria-pressed', st.cermin);
    }
    if (window.ResizeObserver) { new ResizeObserver(ukurKanvas).observe(panggung); } else { window.addEventListener('resize', ukurKanvas); }
    ukurKanvas();

    // ---------- muat foto
    function muatBerkas(f) {
        if (!f) return;
        if (!/^image\//.test(f.type) && !/\.(jpe?g|png|webp|heic|heif)$/i.test(f.name || '')) { toast('Berkas ini bukan foto. Pilih JPG atau PNG.', true); return; }
        if (f.size > 40 * 1024 * 1024) { toast('Foto terlalu besar (maks. 40 MB).', true); return; }
        var url = URL.createObjectURL(f), img = new Image();
        img.onload = function () {
            // perkecil foto sangat besar agar ringan di HP (tetap jauh di atas resolusi hasil)
            var maks = 2600, s = Math.min(1, maks / Math.max(img.naturalWidth, img.naturalHeight));
            if (s < 1) {
                var c = document.createElement('canvas');
                c.width = Math.round(img.naturalWidth * s); c.height = Math.round(img.naturalHeight * s);
                var cx = c.getContext('2d'); cx.imageSmoothingQuality = 'high'; cx.drawImage(img, 0, 0, c.width, c.height);
                foto = c;
            } else { foto = img; }
            st = { zoom: 1, putar: 0, cermin: false, x: 0, y: 0 };
            $('ajakan').hidden = true; $('siluet').hidden = true;
            $('panelAwal').hidden = true; $('panelAtur').hidden = false; $('bilahBawah').hidden = false;
            document.body.classList.add('ada-foto');
            var p = $('petunjuk'); p.hidden = false; setTimeout(function () { p.hidden = true; }, 7000);
            setLangkah(2); render();
            if (window.innerWidth < 1024) { panggung.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
        };
        img.onerror = function () {
            URL.revokeObjectURL(url);
            toast(/hei[cf]/i.test(f.type + f.name) ? 'Foto HEIC belum didukung browser ini. Ubah ke JPG atau ambil tangkapan layar fotonya.' : 'Foto tidak dapat dibuka. Coba foto lain.', true);
        };
        img.src = url;
    }
    var inputFoto = $('inputFoto'), inputKamera = $('inputKamera');
    document.querySelectorAll('.js-pilih-foto').forEach(function (b) { b.addEventListener('click', function () { inputFoto.click(); }); });
    $('tombolKamera').addEventListener('click', function () { inputKamera.click(); });
    [inputFoto, inputKamera].forEach(function (inp) { inp.addEventListener('change', function () { muatBerkas(inp.files[0]); inp.value = ''; }); });
    $('ajakan').addEventListener('click', function (e) { if (!e.target.closest('button')) inputFoto.click(); });

    // seret & lepas berkas, tempel dari papan klip
    ['dragenter', 'dragover'].forEach(function (ev) { panggung.addEventListener(ev, function (e) { if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') > -1) { e.preventDefault(); panggung.classList.add('seret-berkas'); } }); });
    ['dragleave', 'drop'].forEach(function (ev) { panggung.addEventListener(ev, function (e) { e.preventDefault(); panggung.classList.remove('seret-berkas'); }); });
    panggung.addEventListener('drop', function (e) { if (e.dataTransfer.files[0]) muatBerkas(e.dataTransfer.files[0]); });
    document.addEventListener('paste', function (e) {
        var items = (e.clipboardData || {}).items || [];
        for (var i = 0; i < items.length; i++) { if (items[i].type.indexOf('image') === 0) { muatBerkas(items[i].getAsFile()); e.preventDefault(); return; } }
    });

    // ---------- gestur: seret, cubit (zoom + putar), gulir
    var penunjuk = new Map(), awalGestur = null;
    function skalaLayar() { return CFG.lebar / panggung.getBoundingClientRect().width; }
    function gesturDua() {
        var p = Array.from(penunjuk.values());
        var dx = p[1].x - p[0].x, dy = p[1].y - p[0].y;
        return { jarak: Math.hypot(dx, dy), sudut: Math.atan2(dy, dx) * 180 / Math.PI, tx: (p[0].x + p[1].x) / 2, ty: (p[0].y + p[1].y) / 2 };
    }
    panggung.addEventListener('pointerdown', function (e) {
        if (!foto) return;
        panggung.setPointerCapture(e.pointerId);
        penunjuk.set(e.pointerId, { x: e.clientX, y: e.clientY });
        panggung.classList.add('menyeret'); $('petunjuk').hidden = true;
        if (penunjuk.size === 2) { awalGestur = Object.assign(gesturDua(), { zoom: st.zoom, putar: st.putar, x: st.x, y: st.y }); }
    });
    panggung.addEventListener('pointermove', function (e) {
        if (!penunjuk.has(e.pointerId)) return;
        var lama = penunjuk.get(e.pointerId), k = skalaLayar();
        penunjuk.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (penunjuk.size === 1) {
            st.x += (e.clientX - lama.x) * k; st.y += (e.clientY - lama.y) * k;
        } else if (penunjuk.size === 2 && awalGestur) {
            var g = gesturDua();
            st.zoom = batas(awalGestur.zoom * g.jarak / Math.max(awalGestur.jarak, 1), ZOOM_MIN, ZOOM_MAX);
            st.putar = awalGestur.putar + (g.sudut - awalGestur.sudut);
            st.x = awalGestur.x + (g.tx - awalGestur.tx) * k; st.y = awalGestur.y + (g.ty - awalGestur.ty) * k;
        }
        render();
    });
    function lepas(e) {
        penunjuk.delete(e.pointerId);
        if (penunjuk.size < 2) awalGestur = null;
        if (!penunjuk.size) panggung.classList.remove('menyeret');
    }
    panggung.addEventListener('pointerup', lepas); panggung.addEventListener('pointercancel', lepas);
    panggung.addEventListener('wheel', function (e) {
        if (!foto) return; e.preventDefault();
        zoomDi(st.zoom * Math.exp(-e.deltaY * 0.0015), e.clientX, e.clientY);
    }, { passive: false });
    panggung.addEventListener('dblclick', function () { if (foto) reset(); });

    // zoom yang menjaga titik di bawah kursor tetap di tempatnya
    function zoomDi(zBaru, cx, cy) {
        zBaru = batas(zBaru, ZOOM_MIN, ZOOM_MAX);
        if (cx !== undefined) {
            var r = panggung.getBoundingClientRect(), k = skalaLayar();
            var px = (cx - r.left - r.width / 2) * k, py = (cy - r.top - r.height / 2) * k, f = zBaru / st.zoom;
            st.x = px - (px - st.x) * f; st.y = py - (py - st.y) * f;
        } else {
            var f2 = zBaru / st.zoom; st.x *= f2; st.y *= f2;
        }
        st.zoom = zBaru; render();
    }

    // ---------- kendali panel & papan ketik
    geserZoom.addEventListener('input', function () { zoomDi(geserKeZoom(+geserZoom.value)); });
    geserPutar.addEventListener('input', function () { st.putar = +geserPutar.value; render(); });
    document.querySelectorAll('[data-zoom]').forEach(function (b) { b.addEventListener('click', function () { zoomDi(st.zoom * (b.dataset.zoom > 0 ? 1.15 : 1 / 1.15)); }); });
    document.querySelectorAll('[data-putar]').forEach(function (b) { b.addEventListener('click', function () { st.putar = Math.round((st.putar + +b.dataset.putar) / 90) * 90; render(); }); });
    $('alatCermin').addEventListener('click', function () { st.cermin = !st.cermin; render(); });
    $('alatTengah').addEventListener('click', function () { st.x = 0; st.y = 0; render(); });
    $('alatReset').addEventListener('click', reset);
    function reset() { st = { zoom: 1, putar: 0, cermin: false, x: 0, y: 0 }; render(); }
    panggung.addEventListener('keydown', function (e) {
        if (!foto) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); inputFoto.click(); } return; }
        var lang = (e.shiftKey ? 60 : 12) * skalaLayar(), ok = true;
        switch (e.key) {
            case 'ArrowLeft': st.x -= lang; break; case 'ArrowRight': st.x += lang; break;
            case 'ArrowUp': st.y -= lang; break; case 'ArrowDown': st.y += lang; break;
            case '+': case '=': zoomDi(st.zoom * 1.1); break; case '-': case '_': zoomDi(st.zoom / 1.1); break;
            case '[': st.putar -= e.shiftKey ? 15 : 1; break; case ']': st.putar += e.shiftKey ? 15 : 1; break;
            case '0': reset(); break; default: ok = false;
        }
        if (ok) { e.preventDefault(); render(); }
    });

    // ---------- ekspor
    function buatBlob() {
        return new Promise(function (ok, gagal) {
            var siap = function () {
                var c = document.createElement('canvas'); c.width = CFG.lebar; c.height = CFG.tinggi;
                gambar(c.getContext('2d'), CFG.lebar, CFG.tinggi, true);
                // jaga di bawah ±1,9 MB agar lolos batas unggah hosting yang ketat (bawaan PHP 2 MB)
                var mutu = [0.92, 0.86, 0.8, 0.72], i = 0;
                (function coba() {
                    c.toBlob(function (b) {
                        if (!b) { gagal(new Error('blob')); return; }
                        if (b.size > 1.9 * 1024 * 1024 && ++i < mutu.length) { coba(); return; }
                        ok(b);
                    }, 'image/jpeg', mutu[i]);
                })();
            };
            if (bingkai.complete && bingkai.naturalWidth) siap();
            else { bingkai.onload = siap; bingkai.onerror = function () { gagal(new Error('bingkai')); }; }
        });
    }
    function proses(tampil, judul, ket, persen) {
        $('layarProses').hidden = !tampil;
        if (judul) $('prosesJudul').textContent = judul;
        if (ket) $('prosesKet').textContent = ket;
        if (persen !== undefined) $('prosesBatang').style.width = persen + '%';
    }
    function unduhBlob(b) {
        var a = document.createElement('a'), u = URL.createObjectURL(b);
        a.href = u; a.download = CFG.namaBerkas; document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(u); }, 4000);
    }

    document.querySelectorAll('.js-unduh').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!foto || sibuk) return;
            buatBlob().then(function (blob) { unduhBlob(blob); setLangkah(3); toast('Foto tersimpan di perangkatmu.'); })
                .catch(function () { toast('Gagal membuat foto. Muat ulang halaman lalu coba lagi.', true); });
        });
    });

    document.querySelectorAll('.js-selesai').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!foto || sibuk) return;
            sibuk = true; setLangkah(3);
            proses(true, 'Menyiapkan fotomu…', 'Sebentar, sedang menggabungkan bingkai', 8);
            buatBlob().then(function (blob) {
                var fd = new FormData(); fd.append('gambar', blob, CFG.namaBerkas);
                var xhr = new XMLHttpRequest();
                xhr.open('POST', CFG.kirim);
                xhr.setRequestHeader('X-CSRF-TOKEN', CFG.csrf);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.upload.onprogress = function (e) { if (e.lengthComputable) proses(true, 'Mengunggah…', 'Membuat tautan berbagi untukmu', 10 + Math.round(e.loaded / e.total * 80)); };
                xhr.onload = function () {
                    var data = {}; try { data = JSON.parse(xhr.responseText); } catch (er) {}
                    if (xhr.status === 200 && data.url) {
                        proses(true, 'Berhasil!', 'Membuka halaman berbagi…', 100);
                        window.location.href = data.url; return;
                    }
                    var pesan = xhr.status === 419 ? 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                        : xhr.status === 413 ? 'Foto terlalu besar untuk server. Pakai "Unduh saja".'
                        : (data.pesan || (data.errors && Object.values(data.errors)[0][0]) || 'Gagal membuat tautan. Coba lagi, atau pakai "Unduh saja".');
                    gagalKirim(pesan, blob);
                };
                xhr.onerror = function () { gagalKirim('Koneksi terputus. Periksa internetmu, atau pakai "Unduh saja".', blob); };
                xhr.send(fd);
            }).catch(function () { gagalKirim('Gagal membuat foto. Muat ulang halaman lalu coba lagi.'); });
        });
    });
    function gagalKirim(pesan, blob) {
        sibuk = false; proses(false); setLangkah(2); toast(pesan, true);
        if (blob) { var u = document.querySelector('.js-unduh'); u && u.focus(); }
    }

    if (CFG.pesanAwal) setTimeout(function () { toast(CFG.pesanAwal); }, 400);
})();
</script>
</body>
</html>
