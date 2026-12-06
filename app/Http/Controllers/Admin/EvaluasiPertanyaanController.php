<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EvaluasiPertanyaan;
use Illuminate\Http\Request;

class EvaluasiPertanyaanController extends Controller
{
    public function index(Request $request)
    {
        $pertanyaan = EvaluasiPertanyaan::orderBy('urutan')
            ->cariCerdas($request->input('search'), ['pertanyaan'])
            ->when($request->filled('tipe'), fn ($q) => $q->where('tipe_jawaban', $request->input('tipe')))
            ->halaman(10);
        return view('admin.evaluasi.pertanyaan.index', compact('pertanyaan'));
    }

    public function create()
    {
        return view('admin.evaluasi.pertanyaan.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'pertanyaan' => 'required|string',
            'tipe_jawaban' => 'required|in:skala_1_5,teks',
            'urutan' => 'required|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        EvaluasiPertanyaan::create([
            'pertanyaan' => $request->pertanyaan,
            'tipe_jawaban' => $request->tipe_jawaban,
            'urutan' => $request->urutan ?? 0,
            'is_active' => $request->has('is_active'),
        ]);

        // PERBAIKAN: Menambahkan 'admin.' pada route
        return redirect()->route('admin.evaluasi-pertanyaan.index')->with('success', 'Pertanyaan evaluasi berhasil dibuat.');
    }

    public function edit(EvaluasiPertanyaan $evaluasi_pertanyaan)
    {
        return view('admin.evaluasi.pertanyaan.edit', ['pertanyaan' => $evaluasi_pertanyaan]);
    }

    public function update(Request $request, EvaluasiPertanyaan $evaluasi_pertanyaan)
    {
        $request->validate([
            'pertanyaan' => 'required|string',
            'tipe_jawaban' => 'required|in:skala_1_5,teks',
            'urutan' => 'required|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $evaluasi_pertanyaan->update([
            'pertanyaan' => $request->pertanyaan,
            'tipe_jawaban' => $request->tipe_jawaban,
            'urutan' => $request->urutan ?? 0,
            'is_active' => $request->has('is_active'),
        ]);

        // PERBAIKAN: Menambahkan 'admin.' pada route
        return redirect()->route('admin.evaluasi-pertanyaan.index')->with('success', 'Pertanyaan evaluasi berhasil diperbarui.');
    }

    public function destroy(EvaluasiPertanyaan $evaluasi_pertanyaan)
    {
        // Menghapus pertanyaan yang sudah dijawab akan menghapus jawaban historis & mengubah skor dosen di sesi lampau
        if (\App\Models\EvaluasiJawaban::where('evaluasi_pertanyaan_id', $evaluasi_pertanyaan->id)->exists()) {
            return redirect()->route('admin.evaluasi-pertanyaan.index')
                ->with('error', 'Pertanyaan ini sudah dijawab pada sesi evaluasi sehingga tidak dapat dihapus. Nonaktifkan pertanyaan agar tidak muncul lagi.');
        }

        $evaluasi_pertanyaan->delete();

        // PERBAIKAN: Menambahkan 'admin.' pada route
        return redirect()->route('admin.evaluasi-pertanyaan.index')->with('success', 'Pertanyaan evaluasi berhasil dihapus.');
    }
}