@php
    $singkatan = \App\Models\Pengaturan::get('singkatan_kampus', 'STT GPI Papua');
    $urlGambar = asset('storage/' . $hasil->gambar);
    $urlHasil = \App\Support\GambarBagikan::absolut(route('echo.hasil', $hasil->kode));
    $urlCampaign = \App\Support\GambarBagikan::absolut(route('echo.show', $campaign->slug));
    $caption = trim((string) $campaign->caption);
    $teksBagikan = ($caption !== '' ? $caption : $campaign->judul) . "\n\nLihat fotoku & buat versimu: " . $urlHasil;
    $teksPendek = \Illuminate\Support\Str::limit($caption !== '' ? $caption : $campaign->judul, 200);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    @include('echo._kepala', ['judulHalaman' => $campaign->judul])
    <meta name="robots" content="noindex, nofollow">
    @include('partials._meta_sosial', [
        'judul' => $campaign->judul . ' · Echo ' . $singkatan,
        'deskripsi' => ($campaign->deskripsi ?: 'Aku sudah pasang bingkainya.') . ' Buat versimu sendiri — gratis, tanpa daftar.',
        'gambar' => \App\Support\EchoGambar::ogHasil($hasil),
        'tautan' => route('echo.hasil', $hasil->kode),
    ])
    <style>
        .latar-blur { position: fixed; inset: -60px; z-index: -1; background-size: cover; background-position: center; filter: blur(48px) saturate(1.25); transform: scale(1.1); opacity: .55; }
        .latar-rona { position: fixed; inset: 0; z-index: -1; background: linear-gradient(180deg, rgba(2, 6, 23, .55) 0%, rgba(2, 6, 23, .85) 100%);
            background:
            radial-gradient(ellipse at top left, color-mix(in srgb, var(--pub-primary) 55%, transparent), transparent 60%),
            linear-gradient(180deg, rgba(2, 6, 23, .55) 0%, rgba(2, 6, 23, .85) 100%); }
        .kaca { background: rgba(255, 255, 255, .08); border: 1px solid rgba(255, 255, 255, .14); backdrop-filter: blur(18px) saturate(1.3); -webkit-backdrop-filter: blur(18px) saturate(1.3); }
        .foto-hasil { box-shadow: 0 40px 80px -24px rgba(0, 0, 0, .65), 0 0 0 1px rgba(255, 255, 255, .12); }
        .melayang { animation: melayang 6s ease-in-out infinite; }
        @keyframes melayang { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
        .masuk-foto { animation: masukFoto .9s cubic-bezier(.16, 1, .3, 1) both; }
        @keyframes masukFoto { from { opacity: 0; transform: translateY(26px) scale(.94) rotate(-1.5deg); } to { opacity: 1; transform: none; } }
        .sos { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 12px 4px; border-radius: 16px; font-size: 11px; font-weight: 700; color: #fff; transition: transform .18s cubic-bezier(.16, 1, .3, 1), background .18s; background: rgba(255, 255, 255, .07); border: 1px solid rgba(255, 255, 255, .1); }
        .sos:hover { transform: translateY(-2px); background: rgba(255, 255, 255, .14); }
        .sos .ik { width: 44px; height: 44px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 19px; box-shadow: 0 8px 18px -8px rgba(0, 0, 0, .5); }
        .tombol-cahaya { position: relative; overflow: hidden; }
        .tombol-cahaya::after { content: ""; position: absolute; top: 0; left: -60%; width: 40%; height: 100%; background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .45), transparent); transform: skewX(-20deg); animation: kilau 3.2s ease-in-out 1s infinite; }
        @keyframes kilau { 0% { left: -60%; } 40%, 100% { left: 130%; } }
        /* Foto baru jadi: begitu foto "mendarat", gema emas memancar dari tepinya (bahasa yang sama dengan riak logo echo) */
        .gema { position: absolute; inset: 0; pointer-events: none; }
        .gema span { position: absolute; inset: 0; border-radius: 1rem; border: 1.5px solid #f9a21b; opacity: 0; }
        .gema-aktif .gema span { animation: gema 1.4s cubic-bezier(.22, .61, .36, 1) .7s; }
        .gema-aktif .gema span:nth-child(2) { animation-delay: .98s; border-color: rgba(249, 162, 27, .6); }
        @keyframes gema { 0% { inset: 0; opacity: .9; } 100% { inset: -38px; opacity: 0; border-radius: 2.75rem; } }
        .gema-aktif .foto-hasil { animation: sorot 1.8s ease .7s; }
        @keyframes sorot {
            0%, 100% { box-shadow: 0 40px 80px -24px rgba(0, 0, 0, .65), 0 0 0 1px rgba(255, 255, 255, .12); }
            14% { box-shadow: 0 40px 80px -24px rgba(0, 0, 0, .65), 0 0 0 2px rgba(249, 162, 27, .9); }
        }
        /* centang di label "Fotomu sudah jadi" tergambar sekali */
        .centang { fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; flex-shrink: 0; }
        .centang circle { stroke-dasharray: 41; stroke-dashoffset: 41; transform: rotate(-90deg); transform-origin: center; transform-box: fill-box; animation: gambarGaris .6s ease-out .95s forwards; }
        .centang path { stroke-dasharray: 9; stroke-dashoffset: 9; animation: gambarGaris .35s ease-out 1.45s forwards; }
        @keyframes gambarGaris { to { stroke-dashoffset: 0; } }
        @media (prefers-reduced-motion: reduce) {
            .melayang, .masuk-foto, .tombol-cahaya::after, .gema span, .gema-aktif .foto-hasil { animation: none; }
            .centang circle, .centang path { animation: none; stroke-dashoffset: 0; }
        }
    </style>
</head>
<body class="antialiased text-slate-800 flex flex-col min-h-screen bg-slate-950">
    @include('partials.public_navbar')

    <div class="latar-blur" style="background-image: url('{{ $urlGambar }}');"></div>
    <div class="latar-rona"></div>

    <main class="relative z-10 flex-grow text-white">
        <div class="max-w-6xl mx-auto px-4 py-8 md:py-14 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_420px] gap-8 lg:gap-12 items-center">

            {{-- Foto --}}
            <section class="flex justify-center" style="overflow-x: clip;">{{-- gema tidak boleh membuat halaman HP bisa digeser ke samping --}}
                <figure class="relative w-full masuk-foto {{ $baru ? 'gema-aktif' : '' }}" style="max-width: {{ $campaign->rasio === '9:16' ? '360px' : ($campaign->rasio === '4:5' ? '440px' : '520px') }};">
                    @if($baru)<div class="gema" aria-hidden="true"><span></span><span></span></div>@endif
                    <div class="melayang relative">
                        <img src="{{ $urlGambar }}" alt="Foto Echo {{ $campaign->judul }}" class="foto-hasil w-full rounded-2xl bg-white"
                             width="{{ $campaign->lebar() }}" height="{{ $campaign->tinggi() }}">
                    </div>
                    <figcaption class="absolute -top-3 left-4">@include('partials._echo_logo', ['ukuran' => 'sm'])</figcaption>
                </figure>
            </section>

            {{-- Panel --}}
            <section class="space-y-4 echo-muncul" style="animation-delay:.15s">
                @if($milik)
                    <div>
                        <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-300 bg-emerald-400/10 border border-emerald-300/20 rounded-full px-3 py-1">
                            @if($baru)
                                <svg class="centang" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><circle cx="8" cy="8" r="6.5"/><path d="M5 8.3l2 2 4-4.3"/></svg> Fotomu sudah jadi
                            @else
                                <i class="fa-solid fa-circle-check"></i> Foto milikmu
                            @endif
                        </div>
                        <h1 class="font-display text-3xl md:text-4xl font-extrabold tracking-tight mt-3 leading-tight">Saatnya <span class="echo-emas">digaungkan!</span></h1>
                        <p class="text-white/70 mt-2">{{ $campaign->judul }}: bagikan ke teman-temanmu dan ajak mereka ikut memasang bingkainya.</p>
                    </div>

                    <button type="button" id="tombolBagikan" hidden class="tombol-cahaya w-full bg-white text-slate-900 font-extrabold py-4 rounded-2xl flex items-center justify-center gap-2.5 text-base shadow-2xl hover:bg-amber-50 transition">
                        <i class="fa-solid fa-share-nodes"></i> <span>Bagikan foto</span>
                        <span class="text-[11px] font-semibold text-slate-500 hidden sm:inline">Story IG, WA & lainnya</span>
                    </button>
                @else
                    <div>
                        <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-amber-300 bg-amber-400/10 border border-amber-300/20 rounded-full px-3 py-1">
                            <i class="fa-solid fa-wave-square"></i> Echo · {{ $singkatan }}
                        </div>
                        <h1 class="font-display text-3xl md:text-4xl font-extrabold tracking-tight mt-3 leading-tight">{{ $campaign->judul }}</h1>
                        <p class="text-white/70 mt-2">{{ $campaign->deskripsi ?: 'Seseorang sudah memasang bingkai ini.' }} <strong class="text-white">Sekarang giliranmu!</strong></p>
                    </div>
                    @if($campaign->sedangTayang())
                        <a href="{{ $urlCampaign }}" class="tombol-cahaya w-full bg-white text-slate-900 font-extrabold py-4 rounded-2xl flex items-center justify-center gap-2.5 text-base shadow-2xl hover:bg-amber-50 transition">
                            <i class="fa-solid fa-wand-magic-sparkles"></i> Buat versi kamu
                        </a>
                    @endif
                @endif

                {{-- Jejaring sosial --}}
                <div class="kaca rounded-3xl p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-white/50 mb-3 px-1">{{ $milik ? 'Kirim ke' : 'Teruskan ke teman' }}</div>
                    <div class="grid grid-cols-3 sm:grid-cols-6 lg:grid-cols-3 gap-2">
                        <a class="sos" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode($teksBagikan) }}"><span class="ik bg-[#25D366]"><i class="fab fa-whatsapp"></i></span>WhatsApp</a>
                        <a class="sos" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($urlHasil) }}"><span class="ik bg-[#1877F2]"><i class="fab fa-facebook-f"></i></span>Facebook</a>
                        <a class="sos" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?text={{ rawurlencode($teksPendek) }}&url={{ rawurlencode($urlHasil) }}"><span class="ik bg-black border border-white/20 font-black">𝕏</span>X</a>
                        <a class="sos" target="_blank" rel="noopener" href="https://t.me/share/url?url={{ rawurlencode($urlHasil) }}&text={{ rawurlencode($teksPendek) }}"><span class="ik bg-[#229ED9]"><i class="fab fa-telegram-plane"></i></span>Telegram</a>
                        <button type="button" class="sos js-salin" data-salin="{{ $urlHasil }}" data-pesan="Tautan disalin"><span class="ik bg-slate-600"><i class="fa-solid fa-link"></i></span><span>Salin tautan</span></button>
                        <a class="sos" href="{{ route('echo.unduh', $hasil->kode) }}" id="tombolUnduh"><span class="ik bg-echo-emas text-slate-900"><i class="fa-solid fa-download"></i></span>Unduh</a>
                    </div>
                    @if($milik)
                        <p class="text-[11px] text-white/50 mt-3 px-1 leading-relaxed"><i class="fab fa-instagram mr-1"></i> <strong class="text-white/70">Instagram:</strong> pakai tombol "Bagikan foto" di HP, atau unduh lalu unggah ke Story/Feed dan tempel caption di bawah.</p>
                    @endif
                </div>

                {{-- Caption --}}
                @if($caption !== '')
                    <div class="kaca rounded-3xl p-4">
                        <div class="flex items-center justify-between mb-2 px-1">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-white/50">Caption</span>
                            <button type="button" class="js-salin text-xs font-bold text-amber-300 hover:text-amber-200 inline-flex items-center gap-1.5" data-salin="{{ $caption }}" data-pesan="Caption disalin — tinggal tempel">
                                <i class="fa-regular fa-copy"></i> <span>Salin caption</span>
                            </button>
                        </div>
                        <p class="text-sm text-white/85 whitespace-pre-line leading-relaxed bg-black/20 rounded-2xl px-4 py-3 max-h-40 overflow-auto">{{ $caption }}</p>
                    </div>
                @endif

                {{-- Masa berlaku & privasi --}}
                <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-white/55 px-1">
                    <span id="hitungMundur" data-sampai="{{ $hasil->kedaluwarsa_at->toIso8601String() }}">
                        <i class="fa-regular fa-clock mr-1"></i> Tautan aktif hingga {{ $hasil->kedaluwarsa_at->translatedFormat('d M, H:i') }}
                    </span>
                    @if($milik)
                        <form action="{{ route('echo.hapus', $hasil->kode) }}" method="POST" onsubmit="return confirm('Hapus foto ini sekarang? Tautan akan langsung tidak bisa dibuka.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="hover:text-rose-300 transition"><i class="fa-regular fa-trash-can mr-1"></i> Hapus sekarang</button>
                        </form>
                    @endif
                </div>

                @if($milik && $campaign->sedangTayang())
                    <a href="{{ $urlCampaign }}" class="block text-center text-sm font-semibold text-white/70 hover:text-white pt-1"><i class="fa-solid fa-rotate-left mr-1"></i> Buat ulang dengan foto lain</a>
                @endif
            </section>
        </div>
    </main>

    <div id="toast" class="echo-toast bg-white text-slate-900 text-sm font-bold px-4 py-3 rounded-xl shadow-2xl" role="status" aria-live="polite"></div>

    <div class="relative z-10">@include('partials.public_footer')</div>

<script>
(function () {
    'use strict';
    var CFG = {
        gambar: @json($urlGambar), url: @json($urlHasil), judul: @json($campaign->judul),
        teks: @json($teksBagikan), nama: @json('echo-' . $campaign->slug . '.jpg'), baru: @json($baru), milik: @json($milik)
    };
    var $ = function (id) { return document.getElementById(id); };

    var toastT;
    function toast(p) { var t = $('toast'); t.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-500 mr-2"></i>' + p; t.classList.add('tampil'); clearTimeout(toastT); toastT = setTimeout(function () { t.classList.remove('tampil'); }, 2400); }

    // salin
    function salin(teks) {
        if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(teks);
        return new Promise(function (ok) { var ta = document.createElement('textarea'); ta.value = teks; ta.style.position = 'fixed'; ta.style.opacity = 0; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); } catch (e) {} ta.remove(); ok(); });
    }
    document.querySelectorAll('.js-salin').forEach(function (b) {
        b.addEventListener('click', function () {
            salin(b.dataset.salin).then(function () {
                toast(b.dataset.pesan || 'Disalin');
                var l = b.querySelector('span:last-child'); if (l && !l.classList.contains('ik')) { var a = l.textContent; l.textContent = 'Tersalin!'; setTimeout(function () { l.textContent = a; }, 1600); }
            });
        });
    });

    // Bagikan bawaan HP: kirim FOTO-nya langsung (Story IG/WA), bila tidak bisa kirim tautan
    var tombol = $('tombolBagikan'), berkas = null;
    if (tombol && navigator.share) {
        tombol.hidden = false;
        fetch(CFG.gambar).then(function (r) { return r.blob(); }).then(function (b) {
            var f = new File([b], CFG.nama, { type: 'image/jpeg' });
            if (navigator.canShare && navigator.canShare({ files: [f] })) berkas = f;
        }).catch(function () {});
        tombol.addEventListener('click', function () {
            var data = berkas ? { files: [berkas], title: CFG.judul, text: CFG.teks } : { title: CFG.judul, text: CFG.teks, url: CFG.url };
            navigator.share(data).catch(function (e) {
                if (e && e.name === 'AbortError') return;
                navigator.share({ title: CFG.judul, text: CFG.teks, url: CFG.url }).catch(function () {});
            });
        });
    }

    // hitung mundur masa berlaku
    var hm = $('hitungMundur');
    function perbaruiMundur() {
        var sisa = new Date(hm.dataset.sampai) - new Date();
        if (sisa <= 0) { hm.innerHTML = '<i class="fa-regular fa-clock mr-1"></i> Tautan sudah kedaluwarsa'; return; }
        var j = Math.floor(sisa / 3600000), m = Math.floor(sisa % 3600000 / 60000);
        hm.innerHTML = '<i class="fa-regular fa-clock mr-1"></i> Tautan aktif <strong class="' + (j < 1 ? 'text-rose-300' : 'text-white/80') + '">' + (j ? j + ' jam ' : '') + m + ' menit</strong> lagi · lalu terhapus otomatis';
    }
    perbaruiMundur(); setInterval(perbaruiMundur, 30000);

    // efek gema hanya sekali: buang ?baru=1 agar muat ulang / tautan yang disalin dari bilah alamat tidak memicunya lagi
    if (CFG.baru && history.replaceState) history.replaceState(null, '', location.pathname);
})();
</script>
</body>
</html>
