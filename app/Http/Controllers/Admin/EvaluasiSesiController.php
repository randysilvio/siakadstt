<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EvaluasiSesi;
use App\Models\TahunAkademik;
use App\Services\KalenderPengendali;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EvaluasiSesiController extends Controller
{
    public function index(Request $request)
    {
        $sesi = EvaluasiSesi::with('tahunAkademik')->latest()
            ->cariCerdas($request->input('search'), ['nama_sesi', 'tahunAkademik.tahun', 'tahunAkademik.semester'])
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'aktif'))
            ->halaman(10);
        return view('admin.evaluasi.sesi.index', compact('sesi'));
    }

    public function create()
    {
        // Mengambil data tahun akademik untuk dropdown
        $tahunAkademik = TahunAkademik::orderBy('tahun', 'desc')->get();
        return view('admin.evaluasi.sesi.create', compact('tahunAkademik'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_sesi' => 'required|string|max:255',
            'tahun_akademik_id' => 'required|exists:tahun_akademiks,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'is_active' => 'sometimes|boolean',
        ]);

        $catatan = DB::transaction(function () use ($request) {
            $sesi = EvaluasiSesi::create([
                'nama_sesi' => $request->nama_sesi,
                'tahun_akademik_id' => $request->tahun_akademik_id,
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'is_active' => $request->has('is_active'),
            ]);
            return $request->has('is_active') ? $this->sinkronKalender($sesi, $request) : null;
        });

        return redirect()->route('admin.evaluasi-sesi.index')->with('success', 'Sesi evaluasi berhasil dibuat.' . ($catatan ? ' ' . $catatan : ''));
    }

    /**
     * Sesi aktif dicatat sebagai "Periode EDOM" di Kalender Akademik (satu per Tahun Akademik), sehingga tanggalnya cukup
     * diisi sekali. Bila semester itu sudah punya Periode EDOM lain, sesi ini tetap tersimpan tetapi tidak tampil di kalender.
     * @return string catatan untuk admin
     */
    private function sinkronKalender(EvaluasiSesi $sesi, Request $request): string
    {
        $lain = KalenderPengendali::acara('edom', (int) $request->tahun_akademik_id);
        if ($lain && (int) $lain->evaluasi_sesi_id !== $sesi->id) {
            if (KalenderPengendali::pengendaliEdom($sesi)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'tahun_akademik_id' => 'Semester tersebut sudah punya Periode EDOM "' . $lain->judul_kegiatan . '" di Kalender Akademik.',
                ]);
            }
            return 'Sesi ini tidak dicatat di Kalender Akademik karena semester tersebut sudah punya Periode EDOM "' . $lain->judul_kegiatan . '".';
        }
        KalenderPengendali::sinkronDariForm('edom', ['tahun_akademik_id' => (int) $request->tahun_akademik_id, 'evaluasi_sesi_id' => $sesi->id],
            $request->nama_sesi, $request->tanggal_mulai, $request->tanggal_selesai);
        return 'Rentang tanggalnya tercatat sebagai Periode EDOM di Kalender Akademik.';
    }

    public function edit(EvaluasiSesi $evaluasi_sesi)
    {
        $tahunAkademik = TahunAkademik::orderBy('tahun', 'desc')->get();
        return view('admin.evaluasi.sesi.edit', [
            'sesi' => $evaluasi_sesi,
            'tahunAkademik' => $tahunAkademik
        ]);
    }

    public function update(Request $request, EvaluasiSesi $evaluasi_sesi)
    {
        $request->validate([
            'nama_sesi' => 'required|string|max:255',
            'tahun_akademik_id' => 'required|exists:tahun_akademiks,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'is_active' => 'sometimes|boolean',
        ]);

        // Satu data, dua pintu: sesi yang tercatat di kalender selalu aktif sesuai rentang tanggalnya
        $terkendali = (bool) KalenderPengendali::pengendaliEdom($evaluasi_sesi);
        $aktif = $terkendali || $request->has('is_active');
        $catatan = DB::transaction(function () use ($request, $evaluasi_sesi, $aktif) {
            $evaluasi_sesi->update([
                'nama_sesi' => $request->nama_sesi,
                'tahun_akademik_id' => $request->tahun_akademik_id,
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'is_active' => $aktif,
            ]);
            return $aktif ? $this->sinkronKalender($evaluasi_sesi, $request) : null;
        });

        return redirect()->route('admin.evaluasi-sesi.index')->with('success', 'Sesi evaluasi berhasil diperbarui.' . ($catatan && !$terkendali ? ' ' . $catatan : ''));
    }

    public function destroy(EvaluasiSesi $evaluasi_sesi)
    {
        // Jawaban EDOM ikut terhapus (cascade); sesi yang sudah diisi mahasiswa adalah arsip penjaminan mutu
        if (\App\Models\EvaluasiJawaban::where('evaluasi_sesi_id', $evaluasi_sesi->id)->exists()) {
            return redirect()->route('admin.evaluasi-sesi.index')
                ->with('error', 'Sesi evaluasi ini sudah memiliki jawaban mahasiswa sehingga tidak dapat dihapus. Nonaktifkan sesi bila tidak lagi dipakai.');
        }

        DB::transaction(function () use ($evaluasi_sesi) {
            // Periode EDOM di kalender ikut dihapus (melepas kendali juga menghapus sesi yang belum berjawaban)
            if ($k = KalenderPengendali::pengendaliEdom($evaluasi_sesi)) {
                KalenderPengendali::hapus($k);
            }
            $evaluasi_sesi->delete();
        });

        return redirect()->route('admin.evaluasi-sesi.index')->with('success', 'Sesi evaluasi berhasil dihapus.');
    }
}
