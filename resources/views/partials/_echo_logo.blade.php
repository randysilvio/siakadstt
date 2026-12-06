{{--
    Logo/tombol "echo": pil bergradasi warna kampus, gelombang suara emas, dan riak (gema) halus.
    Parameter: $href (opsional; tanpa href tampil sebagai logo saja), $ukuran ('sm' | 'md' | 'lg'), $aktif (bool), $kelas (string).
--}}
@php
    $ukuranEcho = $ukuran ?? 'sm';
    $tagEcho = !empty($href) ? 'a' : 'span';
@endphp
@once
<style>
    .echo-pill {
        position: relative; isolation: isolate; display: inline-flex; align-items: center; gap: .42em;
        padding: .5em 1em .5em .85em; border-radius: 999px; line-height: 1; white-space: nowrap;
        background: linear-gradient(135deg, var(--pub-primary, #1e293b) 0%, var(--pub-accent, #334155) 100%);
        color: #fff !important; text-decoration: none !important; font-weight: 800; letter-spacing: -.035em;
        box-shadow: 0 8px 20px -8px rgba(15, 23, 42, .55), inset 0 1px 0 rgba(255, 255, 255, .18);
        transition: transform .25s cubic-bezier(.16, 1, .3, 1), box-shadow .25s ease;
    }
    a.echo-pill:hover { transform: translateY(-1px) scale(1.03); box-shadow: 0 12px 26px -8px rgba(15, 23, 42, .6), inset 0 1px 0 rgba(255, 255, 255, .22); }
    a.echo-pill:focus-visible { outline: 3px solid #f9a21b; outline-offset: 3px; }
    .echo-pill::before, .echo-pill::after {
        content: ""; position: absolute; inset: 0; border-radius: inherit; z-index: -1; pointer-events: none;
        border: 2px solid #f9a21b; opacity: 0; animation: echoRiak 3s cubic-bezier(.2, .6, .35, 1) infinite;
    }
    .echo-pill::after { animation-delay: 1.5s; }
    .echo-pill.echo-aktif { box-shadow: 0 0 0 2px #fff, 0 0 0 4px #f9a21b; }
    .echo-gelombang { display: inline-flex; align-items: center; gap: .14em; height: .95em; }
    .echo-gelombang i { display: block; width: .19em; height: 100%; border-radius: 99px; background: #f9a21b; transform-origin: center; animation: echoBatang 1.15s ease-in-out infinite; }
    .echo-gelombang i:nth-child(1) { height: 45%; animation-delay: -.2s; }
    .echo-gelombang i:nth-child(2) { height: 80%; animation-delay: -.55s; }
    .echo-gelombang i:nth-child(3) { height: 100%; animation-delay: -.35s; }
    .echo-gelombang i:nth-child(4) { height: 60%; animation-delay: -.8s; }
    .echo-kata { font-family: 'Poppins', 'Inter', system-ui, sans-serif; }
    .echo-kata b { color: #f9a21b; font-weight: 800; }
    .echo-sm { font-size: 14px; }
    .echo-md { font-size: 20px; }
    .echo-lg { font-size: clamp(30px, 6vw, 44px); padding: .42em 1em .42em .8em; }
    .echo-pill.echo-nav { font-size: 13px; padding: .55em .95em .55em .8em; }
    /* di bilah atas yang berwarna sama dengan tombol: latar kaca + garis tepi agar tetap menonjol */
    .echo-pill.echo-bilah { font-size: 11px; padding: .38em .85em .38em .7em; background: rgba(255, 255, 255, .14); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .3); }
    .echo-pill.echo-bilah:hover { background: rgba(255, 255, 255, .22); }
    @keyframes echoRiak { 0% { transform: scale(1); opacity: .6; } 100% { transform: scale(1.28, 1.7); opacity: 0; } }
    @keyframes echoBatang { 0%, 100% { transform: scaleY(.55); } 50% { transform: scaleY(1); } }
    @media (prefers-reduced-motion: reduce) {
        .echo-pill::before, .echo-pill::after, .echo-gelombang i { animation: none; }
    }
</style>
@endonce
<{{ $tagEcho }} @if(!empty($href)) href="{{ $href }}" title="Echo — pasang bingkai foto & bagikan" @endif
    class="echo-pill echo-{{ $ukuranEcho }} {{ !empty($aktif) ? 'echo-aktif' : '' }} {{ $kelas ?? '' }}">
    <span class="echo-gelombang" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
    <span class="echo-kata">echo<b>.</b></span>
</{{ $tagEcho }}>
