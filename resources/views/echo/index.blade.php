<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    @include('echo._kepala', ['judulHalaman' => 'Bingkai Foto'])
    @include('partials._meta_sosial', [
        'judul' => 'Echo — Pasang bingkai foto & gaungkan bersama ' . \App\Models\Pengaturan::get('singkatan_kampus', 'STT GPI Papua'),
        'deskripsi' => 'Pilih bingkai, pasang fotomu, lalu bagikan ke WhatsApp, Instagram, dan Facebook. Gratis, tanpa daftar.',
        'gambar' => $campaigns->first() ? \App\Support\EchoGambar::ogCampaign($campaigns->first()) : null,
        'tautan' => route('echo.index'),
    ])
</head>
<body class="antialiased text-slate-800 flex flex-col min-h-screen bg-slate-50">
    @include('partials.public_navbar')

    <main class="flex-grow">
        {{-- Hero --}}
        <section class="echo-gradasi relative overflow-hidden text-white">
            <div class="absolute inset-0 opacity-[.07]" style="background-image: radial-gradient(circle at 1px 1px, #fff 1px, transparent 0); background-size: 22px 22px;"></div>
            <div class="absolute -right-24 -top-24 w-96 h-96 rounded-full border-[28px] border-white/5"></div>
            <div class="absolute -right-10 -top-10 w-64 h-64 rounded-full border-[18px] border-white/5"></div>
            <div class="relative max-w-6xl mx-auto px-4 py-14 md:py-20">
                <div class="echo-muncul">@include('partials._echo_logo', ['ukuran' => 'lg'])</div>
                <h1 class="font-display text-3xl md:text-5xl font-extrabold tracking-tight mt-6 max-w-3xl leading-tight echo-muncul" style="animation-delay:.08s">
                    Pasang bingkai, <span class="echo-emas">gaungkan</span> dukunganmu.
                </h1>
                <p class="text-white/80 mt-4 max-w-2xl md:text-lg echo-muncul" style="animation-delay:.16s">
                    Pilih bingkai {{ \App\Models\Pengaturan::get('singkatan_kampus', 'STT GPI Papua') }}, pasang fotomu, lalu bagikan ke WhatsApp, Instagram, dan Facebook. Gratis, tanpa daftar.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-8 max-w-3xl echo-muncul" style="animation-delay:.24s">
                    @foreach([['fa-image', 'Pilih foto', 'Dari galeri atau kamera'], ['fa-up-down-left-right', 'Atur posisi', 'Geser, zoom, & putar'], ['fa-share-nodes', 'Bagikan', 'Tautan & foto siap kirim']] as $i => [$ikon, $t, $s])
                        <div class="flex items-center gap-3 bg-white/10 backdrop-blur border border-white/15 rounded-xl px-4 py-3">
                            <span class="w-9 h-9 rounded-full bg-echo-emas text-slate-900 font-bold flex items-center justify-center shrink-0"><i class="fa-solid {{ $ikon }} text-sm"></i></span>
                            <div><div class="font-bold text-sm">{{ $i + 1 }}. {{ $t }}</div><div class="text-xs text-white/70">{{ $s }}</div></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="max-w-6xl mx-auto px-4 py-10 md:py-14">
            @if($campaigns->isEmpty())
                <div class="bg-white pub-radius border border-slate-200 text-center py-16 px-6">
                    <div class="text-5xl text-slate-300 mb-3"><i class="fa-solid fa-wave-square"></i></div>
                    <h2 class="font-display font-bold text-xl text-slate-900">Belum ada bingkai yang dibuka</h2>
                    <p class="text-slate-500 mt-1 text-sm">Nantikan campaign berikutnya — misalnya saat PMB, wisuda, atau dies natalis.</p>
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-2 mt-6 text-sm font-bold text-pub-primary"><i class="fa-solid fa-arrow-left"></i> Kembali ke beranda</a>
                </div>
            @else
                <div class="flex items-end justify-between gap-4 mb-6">
                    <div>
                        <h2 class="font-display font-bold text-2xl text-slate-900">Pilih bingkai</h2>
                        <p class="text-sm text-slate-500">{{ $campaigns->count() }} campaign sedang dibuka</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($campaigns as $c)
                        <div class="echo-muncul" style="animation-delay: {{ min($loop->index, 8) * 0.05 }}s">@include('echo._kartu', ['c' => $c])</div>
                    @endforeach
                </div>
            @endif

            <p class="text-center text-xs text-slate-400 mt-10"><i class="fa-solid fa-lock mr-1"></i> Foto diproses di perangkatmu. Foto yang dibagikan lewat tautan hanya disimpan {{ \App\Models\EchoHasil::MASA_BERLAKU_JAM }} jam lalu dihapus otomatis.</p>
        </section>
    </main>

    @include('partials.public_footer')
</body>
</html>
