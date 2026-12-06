<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PmbPeriod;
use App\Services\KalenderPengendali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PmbPeriodController extends Controller
{
    public function index()
    {
        $periods = PmbPeriod::orderBy('created_at', 'desc')->get();
        return view('admin.pmb.periods.index', compact('periods'));
    }

    public function create()
    {
        return view('admin.pmb.periods.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_gelombang' => 'required|string|max:255',
            'tahun_pmb' => 'required|integer|min:2000|max:2100',
            'tanggal_buka' => 'required|date',
            'tanggal_tutup' => 'required|date|after_or_equal:tanggal_buka',
            'biaya_pendaftaran' => 'required|numeric|min:0',
            // [PERBAIKAN] Validasi dilonggarkan agar terhindar dari bug "Time Format" Laravel
            'tanggal_ujian' => 'nullable|date',
            'jam_mulai_ujian' => 'nullable',
            'jam_selesai_ujian' => 'nullable',
            'jenis_ujian' => 'required|in:online,offline',
            'lokasi_ujian' => 'nullable|string',
        ]);

        if ($request->has('is_active')) {
            PmbPeriod::where('is_active', true)->update(['is_active' => false]);
        }

        DB::transaction(function () use ($request) {
            $p = PmbPeriod::create([
                'nama_gelombang' => $request->nama_gelombang,
                'tahun_pmb' => $request->tahun_pmb,
                'tanggal_buka' => $request->tanggal_buka,
                'tanggal_tutup' => $request->tanggal_tutup,
                'biaya_pendaftaran' => $request->biaya_pendaftaran,
                'is_active' => $request->has('is_active'),
                'tanggal_ujian' => $request->tanggal_ujian,
                'jam_mulai_ujian' => $request->jam_mulai_ujian,
                'jam_selesai_ujian' => $request->jam_selesai_ujian,
                'jenis_ujian' => $request->jenis_ujian,
                'lokasi_ujian' => $request->lokasi_ujian,
            ]);
            $this->sinkronKalender($p, $request);
        });

        return redirect()->route('admin.pmb-periods.index')->with('success', 'Gelombang pendaftaran berhasil dibuat dan tanggal buka–tutupnya tercatat di Kalender Akademik.');
    }

    /** Tanggal buka–tutup disimpan lewat acara Gelombang PMB di kalender (dibuat bila belum ada). */
    private function sinkronKalender(PmbPeriod $p, Request $request): void
    {
        KalenderPengendali::sinkronDariForm('pmb', ['pmb_period_id' => $p->id], 'Pendaftaran PMB ' . $p->nama_gelombang . ' ' . $p->tahun_pmb,
            $request->tanggal_buka, $request->tanggal_tutup);
    }

    public function edit(PmbPeriod $pmbPeriod)
    {
        return view('admin.pmb.periods.edit', compact('pmbPeriod'));
    }

    public function update(Request $request, PmbPeriod $pmbPeriod)
    {
        $request->validate([
            'nama_gelombang' => 'required|string|max:255',
            'tahun_pmb' => 'required|integer|min:2000|max:2100',
            'tanggal_buka' => 'required|date',
            'tanggal_tutup' => 'required|date|after_or_equal:tanggal_buka',
            'biaya_pendaftaran' => 'required|numeric|min:0',
            // [PERBAIKAN] Validasi dilonggarkan
            'tanggal_ujian' => 'nullable|date',
            'jam_mulai_ujian' => 'nullable',
            'jam_selesai_ujian' => 'nullable',
            'jenis_ujian' => 'required|in:online,offline',
            'lokasi_ujian' => 'nullable|string',
        ]);

        if ($request->has('is_active')) {
            PmbPeriod::where('id', '!=', $pmbPeriod->id)->update(['is_active' => false]);
        }

        // Satu data, dua pintu: tanggal buka–tutup di form ini dan di Kalender Akademik adalah acara yang sama
        DB::transaction(function () use ($request, $pmbPeriod) {
            $pmbPeriod->update([
                'nama_gelombang' => $request->nama_gelombang,
                'tahun_pmb' => $request->tahun_pmb,
                'tanggal_buka' => $request->tanggal_buka,
                'tanggal_tutup' => $request->tanggal_tutup,
                'biaya_pendaftaran' => $request->biaya_pendaftaran,
                'is_active' => $request->has('is_active'),
                'tanggal_ujian' => $request->tanggal_ujian,
                'jam_mulai_ujian' => $request->jam_mulai_ujian,
                'jam_selesai_ujian' => $request->jam_selesai_ujian,
                'jenis_ujian' => $request->jenis_ujian,
                'lokasi_ujian' => $request->lokasi_ujian,
            ]);
            $this->sinkronKalender($pmbPeriod, $request);
        });

        return redirect()->route('admin.pmb-periods.index')->with('success', 'Gelombang pendaftaran berhasil diperbarui.');
    }

    public function destroy(PmbPeriod $pmbPeriod)
    {
        if ($pmbPeriod->camabas()->exists()) {
            return back()->with('error', 'Tidak bisa menghapus gelombang yang sudah memiliki pendaftar.');
        }
        DB::transaction(function () use ($pmbPeriod) {
            if ($k = KalenderPengendali::pengendaliPmb($pmbPeriod)) {
                KalenderPengendali::hapus($k);
            }
            $pmbPeriod->delete();
        });
        return back()->with('success', 'Gelombang pendaftaran dihapus beserta agendanya di kalender.');
    }

    public function setActive(PmbPeriod $pmbPeriod)
    {
        PmbPeriod::where('is_active', true)->update(['is_active' => false]);
        $pmbPeriod->update(['is_active' => true]);
        return back()->with('success', 'Gelombang berhasil diaktifkan.');
    }
}