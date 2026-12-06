{{-- Bagian <head> bersama halaman Echo publik. Parameter: $judulHalaman --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="{{ \App\Models\Pengaturan::themeColors()['primary'] ?? '#1e293b' }}">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $judulHalaman }} — Echo {{ \App\Models\Pengaturan::get('singkatan_kampus', 'STT GPI PAPUA') }}</title>
<link rel="icon" href="{{ \App\Models\Pengaturan::logoUrl() }}" type="image/png">
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800|poppins:600,700,800&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = { theme: { extend: { fontFamily: { sans: ['Inter', 'sans-serif'], display: ['Poppins', 'Inter', 'sans-serif'] } } } };
</script>
<style>
    [hidden] { display: none !important; } /* atribut hidden harus menang atas kelas tampilan Tailwind (flex, grid, …) */
    .echo-gradasi { background: linear-gradient(135deg, var(--pub-primary, #1e293b) 0%, var(--pub-accent, #334155) 100%); }
    .echo-emas { color: #f9a21b; }
    .bg-echo-emas { background-color: #f9a21b; }
    .echo-tombol-utama {
        background: linear-gradient(135deg, var(--pub-primary, #1e293b) 0%, var(--pub-accent, #334155) 100%);
        box-shadow: 0 10px 24px -10px rgba(15, 23, 42, .6), inset 0 1px 0 rgba(255, 255, 255, .15);
        transition: transform .2s cubic-bezier(.16, 1, .3, 1), box-shadow .2s ease, opacity .2s;
    }
    .echo-tombol-utama:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 14px 30px -10px rgba(15, 23, 42, .7), inset 0 1px 0 rgba(255, 255, 255, .2); }
    .echo-tombol-utama:disabled { opacity: .55; cursor: not-allowed; }
    .echo-siluet {
        background:
            radial-gradient(circle at 50% 41%, #64748b 0 13.5%, transparent 14%),
            radial-gradient(ellipse 31% 24% at 50% 86%, #64748b 0 99%, transparent 100%),
            linear-gradient(180deg, #cbd5e1, #94a3b8);
    }
    .echo-muncul { animation: echoMuncul .6s cubic-bezier(.16, 1, .3, 1) both; }
    @keyframes echoMuncul { from { opacity: 0; transform: translateY(14px) scale(.985); } to { opacity: 1; transform: none; } }
    .echo-toast { position: fixed; left: 50%; bottom: calc(24px + env(safe-area-inset-bottom)); z-index: 90; transform: translate(-50%, 20px); opacity: 0; pointer-events: none; transition: all .3s cubic-bezier(.16, 1, .3, 1); }
    .echo-toast.tampil { transform: translate(-50%, 0); opacity: 1; }
    @media (prefers-reduced-motion: reduce) { .echo-muncul { animation: none; } }
</style>
