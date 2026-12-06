<!DOCTYPE html>
<html lang="id">
<head>
    @include('echo._kepala', ['judulHalaman' => 'Tidak tersedia'])
    <meta name="robots" content="noindex">
</head>
<body class="antialiased text-slate-800 flex flex-col min-h-screen bg-slate-50">
    @include('partials.public_navbar')

    <main class="flex-grow px-4 py-14 md:py-20">
        <div class="max-w-xl mx-auto text-center echo-muncul">
            <div class="relative w-28 h-28 mx-auto mb-6">
                <div class="absolute inset-0 rounded-full border-2 border-dashed border-slate-300"></div>
                <div class="absolute inset-4 rounded-full border-2 border-slate-200"></div>
                <div class="absolute inset-0 flex items-center justify-center text-4xl text-slate-300"><i class="fa-solid fa-wave-square"></i></div>
            </div>
            <h1 class="font-display text-2xl md:text-3xl font-extrabold text-slate-900">Gemanya sudah hilang</h1>
            <p class="text-slate-500 mt-3 leading-relaxed">{{ $pesan }}</p>

            <div class="flex flex-col sm:flex-row gap-3 justify-center mt-8">
                @if($campaign)
                    <a href="{{ route('echo.show', $campaign->slug) }}" class="echo-tombol-utama text-white font-bold px-6 py-3 rounded-xl inline-flex items-center justify-center gap-2">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> Buat versi kamu
                    </a>
                @endif
                <a href="{{ route('echo.index', ['semua' => 1]) }}" class="bg-white border-2 border-slate-200 hover:border-slate-900 text-slate-800 font-bold px-6 py-3 rounded-xl inline-flex items-center justify-center gap-2 transition">
                    @include('partials._echo_logo', ['ukuran' => 'sm']) Lihat semua bingkai
                </a>
            </div>
        </div>

        @if($lainnya->isNotEmpty() && !$campaign)
            <div class="max-w-5xl mx-auto mt-14">
                <h2 class="font-display font-bold text-lg text-slate-900 mb-4 text-center">Bingkai yang sedang dibuka</h2>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    @foreach($lainnya as $c)
                        @include('echo._kartu', ['c' => $c, 'ringkas' => true])
                    @endforeach
                </div>
            </div>
        @endif
    </main>

    @include('partials.public_footer')
</body>
</html>
