<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EchoCampaign;
use App\Support\EchoGambar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Kelola campaign bingkai Echo (twibbon) — khusus admin. */
class EchoController extends Controller
{
    public function index(Request $request)
    {
        $query = EchoCampaign::query()->latest();

        if ($request->filled('search')) {
            $query->where('judul', 'like', '%' . $request->input('search') . '%');
        }
        $sekarang = now();
        match ($request->input('status')) {
            'tayang' => $query->tayang(),
            'terjadwal' => $query->where('is_aktif', true)->where('mulai', '>', $sekarang),
            'berakhir' => $query->where('is_aktif', true)->where('selesai', '<', $sekarang),
            'nonaktif' => $query->where('is_aktif', false),
            default => null,
        };

        $campaigns = $query->paginate(12)->withQueryString();

        return view('admin.echo.index', compact('campaigns'));
    }

    public function create()
    {
        return view('admin.echo.form', ['campaign' => new EchoCampaign(['rasio' => '1:1', 'is_aktif' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['bingkai'] = EchoGambar::simpanBingkai($request->file('bingkai'), $data['rasio'], $data['slug']);

        $campaign = EchoCampaign::create($data);

        return redirect()->route('admin.echo.index')
            ->with('success', 'Campaign Echo "' . $campaign->judul . '" berhasil dibuat.')
            ->with('echo_baru', $campaign->id);
    }

    public function edit(EchoCampaign $echo)
    {
        return view('admin.echo.form', ['campaign' => $echo]);
    }

    public function update(Request $request, EchoCampaign $echo)
    {
        $data = $this->validasi($request, $echo);

        if ($request->hasFile('bingkai')) {
            $lama = $echo->bingkai;
            $data['bingkai'] = EchoGambar::simpanBingkai($request->file('bingkai'), $data['rasio'], $data['slug']);
            Storage::disk('public')->delete($lama);
        }

        $echo->update($data);

        return redirect()->route('admin.echo.index')->with('success', 'Campaign Echo "' . $echo->judul . '" berhasil diperbarui.');
    }

    public function destroy(EchoCampaign $echo)
    {
        $judul = $echo->judul;
        $echo->delete();

        return redirect()->route('admin.echo.index')->with('success', 'Campaign Echo "' . $judul . '" beserta foto hasil pengunjung telah dihapus.');
    }

    /** Aktif/nonaktif cepat dari daftar. */
    public function toggle(EchoCampaign $echo)
    {
        $echo->update(['is_aktif' => !$echo->is_aktif]);

        return back()->with('success', 'Campaign "' . $echo->judul . '" ' . ($echo->is_aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    private function validasi(Request $request, ?EchoCampaign $campaign = null): array
    {
        $request->merge([
            'slug' => Str::slug($request->input('slug') ?: $request->input('judul')),
        ]);

        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::notIn(EchoCampaign::SLUG_TERLARANG),
                Rule::unique('echo_campaigns', 'slug')->ignore($campaign?->id)],
            'deskripsi' => 'nullable|string|max:1000',
            'caption' => 'nullable|string|max:2200',
            'rasio' => ['required', Rule::in(array_keys(EchoCampaign::UKURAN))],
            'bingkai' => [$campaign ? 'nullable' : 'required', 'file', 'mimes:png', 'max:8192'],
            'mulai' => 'nullable|date',
            'selesai' => 'nullable|date|after:mulai',
        ], [
            'slug.unique' => 'Alamat tautan ini sudah dipakai campaign lain.',
            'slug.not_in' => 'Alamat tautan ini dipakai sistem, silakan pilih yang lain.',
            'bingkai.required' => 'Bingkai PNG wajib diunggah.',
            'bingkai.mimes' => 'Bingkai harus berupa berkas PNG transparan.',
            'bingkai.max' => 'Ukuran berkas bingkai maksimal 8 MB.',
            'selesai.after' => 'Waktu selesai harus setelah waktu mulai.',
        ]);

        // Bingkai baru wajib sesuai rasio; bila rasio diganti tanpa bingkai baru, bingkai lama juga diperiksa.
        if ($request->hasFile('bingkai')) {
            if ($galat = EchoGambar::periksaBingkai($request->file('bingkai'), $data['rasio'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['bingkai' => $galat]);
            }
        } elseif ($campaign && $campaign->rasio !== $data['rasio']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bingkai' => 'Ukuran diganti ke ' . $data['rasio'] . ' — unggah bingkai baru yang sesuai ukuran tersebut.',
            ]);
        }

        $data['is_aktif'] = $request->boolean('is_aktif');
        unset($data['bingkai']);

        return $data;
    }
}
