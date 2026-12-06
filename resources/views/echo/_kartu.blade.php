{{-- Kartu campaign Echo. Parameter: $c (EchoCampaign), $ringkas (bool) --}}
<a href="{{ route('echo.show', $c->slug) }}" class="group block bg-white pub-radius border border-slate-200 overflow-hidden hover-lift focus:outline-none focus-visible:ring-4 focus-visible:ring-amber-400">
    <div class="relative bg-slate-100 flex items-center justify-center {{ !empty($ringkas) ? 'p-4' : 'p-6' }}" style="background-image: radial-gradient(circle at 30% 20%, #f8fafc, #e2e8f0);">
        <div class="relative w-full overflow-hidden rounded-md shadow-lg echo-siluet transition-transform duration-500 group-hover:scale-[1.03]"
             style="aspect-ratio: {{ $c->lebar() }} / {{ $c->tinggi() }}; max-width: {{ $c->rasio === '9:16' ? '58%' : ($c->rasio === '4:5' ? '78%' : '86%') }};">
            <img src="{{ $c->urlBingkai() }}" alt="Bingkai {{ $c->judul }}" class="absolute inset-0 w-full h-full" loading="lazy">
        </div>
        <span class="absolute top-3 right-3 text-[10px] font-bold uppercase tracking-wider bg-white/90 backdrop-blur text-slate-700 px-2 py-1 rounded-full border border-slate-200">
            {{ \App\Models\EchoCampaign::UKURAN[$c->rasio]['label'] }} · {{ $c->rasio }}
        </span>
    </div>
    <div class="{{ !empty($ringkas) ? 'p-4' : 'p-5' }}">
        <h3 class="font-display font-bold text-slate-900 leading-snug {{ !empty($ringkas) ? 'text-sm line-clamp-2' : 'text-lg line-clamp-2' }}">{{ $c->judul }}</h3>
        @if(empty($ringkas) && $c->deskripsi)
            <p class="text-sm text-slate-500 mt-1.5 line-clamp-2">{{ $c->deskripsi }}</p>
        @endif
        <div class="flex items-center justify-between gap-2 mt-3">
            <span class="text-[11px] text-slate-500 font-medium">
                @if($c->selesai)
                    <i class="fa-regular fa-clock mr-1"></i>s.d. {{ $c->selesai->translatedFormat('d M Y') }}
                @else
                    <i class="fa-solid fa-infinity mr-1"></i>Terbuka
                @endif
            </span>
            <span class="text-xs font-bold text-pub-primary inline-flex items-center gap-1.5 group-hover:gap-2.5 transition-all">
                Pasang bingkai <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </span>
        </div>
    </div>
</a>
