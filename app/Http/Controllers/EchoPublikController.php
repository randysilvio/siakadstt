<?php

namespace App\Http\Controllers;

use App\Models\EchoCampaign;
use App\Models\EchoHasil;
use App\Support\EchoGambar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Echo (twibbon) di halaman publik: editor bingkai, tautan berbagi 24 jam, unduh, dan hapus. */
class EchoPublikController extends Controller
{
    public function index(Request $request)
    {
        $campaigns = EchoCampaign::tayang()->latest()->get();

        // Hanya satu campaign: langsung ke editornya agar pengunjung tidak perlu klik dua kali.
        if ($campaigns->count() === 1 && !$request->has('semua')) {
            return redirect()->route('echo.show', $campaigns->first()->slug);
        }

        return view('echo.index', compact('campaigns'));
    }

    public function show(string $slug)
    {
        $campaign = EchoCampaign::where('slug', $slug)->first();
        if (!$campaign || (!$campaign->sedangTayang() && !$this->admin())) {
            return $this->tidakTersedia('Campaign ini sudah berakhir atau belum dibuka.');
        }

        return view('echo.show', [
            'campaign' => $campaign,
            'pratinjauAdmin' => !$campaign->sedangTayang(),
            'lainnya' => EchoCampaign::tayang()->where('id', '!=', $campaign->id)->latest()->take(3)->get(),
        ]);
    }

    public function store(Request $request, string $slug)
    {
        $campaign = EchoCampaign::where('slug', $slug)->first();
        if (!$campaign || (!$campaign->sedangTayang() && !$this->admin())) {
            return response()->json(['pesan' => 'Campaign ini sudah tidak tersedia.'], 410);
        }

        $request->validate(['gambar' => 'required|file|mimes:jpeg,jpg,png|max:10240'], [
            'gambar.required' => 'Foto belum terkirim, silakan coba lagi.',
            'gambar.max' => 'Ukuran foto terlalu besar.',
            'gambar.mimes' => 'Format foto tidak didukung.',
            'gambar.uploaded' => 'Foto gagal terunggah karena melebihi batas server. Pakai "Unduh saja".',
        ]);

        try {
            $hasil = EchoGambar::simpanHasil($request->file('gambar'), $campaign);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['pesan' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Echo: gagal menyimpan hasil: ' . $e->getMessage());
            return response()->json(['pesan' => 'Server sedang sibuk. Coba lagi sebentar, atau pakai tombol "Unduh saja".'], 500);
        }

        // Penanda pemilik (sesi browser ini) untuk menampilkan alat berbagi lengkap & tombol hapus.
        $milik = array_slice(array_merge((array) $request->session()->get('echo_milik', []), [$hasil->kode]), -30);
        $request->session()->put('echo_milik', $milik);

        return response()->json(['url' => route('echo.hasil', ['kode' => $hasil->kode, 'baru' => 1])]);
    }

    public function hasil(Request $request, string $kode)
    {
        $hasil = EchoHasil::with('campaign')->where('kode', $kode)->first();
        if (!$hasil || $hasil->kedaluwarsa() || !Storage::disk('public')->exists($hasil->gambar)) {
            return $this->tidakTersedia('Tautan foto ini sudah kedaluwarsa. Foto Echo hanya disimpan ' . EchoHasil::MASA_BERLAKU_JAM . ' jam lalu dihapus otomatis demi privasi.', $hasil?->campaign, 410);
        }

        $milik = $this->milik($request, $kode);

        return response()->view('echo.hasil', [
            'hasil' => $hasil,
            'campaign' => $hasil->campaign,
            'milik' => $milik,
            'baru' => $milik && $request->boolean('baru'),
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function unduh(string $kode)
    {
        $hasil = EchoHasil::with('campaign')->where('kode', $kode)->first();
        if (!$hasil || $hasil->kedaluwarsa() || !Storage::disk('public')->exists($hasil->gambar)) {
            abort(410);
        }

        $nama = 'echo-' . Str::limit($hasil->campaign->slug, 50, '') . '-' . Str::lower(Str::substr($kode, 0, 5)) . '.jpg';

        return Storage::disk('public')->download($hasil->gambar, $nama, ['Content-Type' => 'image/jpeg']);
    }

    public function hapus(Request $request, string $kode)
    {
        $hasil = EchoHasil::with('campaign')->where('kode', $kode)->first();
        if (!$hasil || !$this->milik($request, $kode)) {
            abort(403, 'Hanya pembuat foto yang dapat menghapusnya.');
        }
        $slug = $hasil->campaign->slug;
        $hasil->delete();
        $request->session()->put('echo_milik', array_values(array_diff((array) $request->session()->get('echo_milik', []), [$kode])));

        return redirect()->route('echo.show', $slug)->with('echo_pesan', 'Fotomu sudah dihapus permanen dari server.');
    }

    // ------------------------------------------------------------------

    private function milik(Request $request, string $kode): bool
    {
        return in_array($kode, (array) $request->session()->get('echo_milik', []), true);
    }

    private function admin(): bool
    {
        return (bool) optional(auth()->user())->hasRole('admin');
    }

    private function tidakTersedia(string $pesan, ?EchoCampaign $campaign = null, int $status = 404)
    {
        return response()->view('echo.tidak_tersedia', [
            'pesan' => $pesan,
            'campaign' => $campaign && $campaign->sedangTayang() ? $campaign : null,
            'lainnya' => EchoCampaign::tayang()->latest()->take(6)->get(),
        ], $status)->header('X-Robots-Tag', 'noindex');
    }
}
