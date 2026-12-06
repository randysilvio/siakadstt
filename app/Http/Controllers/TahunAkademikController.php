<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\TahunAkademik;
use App\Models\KrsPersetujuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Rules\UniqueTahunSemesterRule;
use App\Events\TahunAkademikDiaktifkan;
use App\Services\KalenderPengendali;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TahunAkademikController extends Controller
{
    public function index(): View
    {
        $tahun_akademiks = TahunAkademik::orderBy('tahun', 'desc')
                            ->orderBy('semester', 'desc')
                            ->cariCerdas(request('search'), ['tahun', 'semester'])
                            ->halaman(10);
                            
        return view('tahun-akademik.index', compact('tahun_akademiks'));
    }

    public function create(): View
    {
        $lastTahunAkademik = TahunAkademik::orderBy('tahun', 'desc')->orderBy('semester', 'desc')->first();
        $nextTahun = '';
        $nextSemester = 'Ganjil';

        if ($lastTahunAkademik) {
            if ($lastTahunAkademik->semester == 'Ganjil') {
                $nextTahun = $lastTahunAkademik->tahun;
                $nextSemester = 'Genap';
            } else {
                $years = explode('/', (string) $lastTahunAkademik->tahun);
                $nextStartYear = (int)($years[0] ?? date('Y')) + 1;
                $nextEndYear = (int)($years[1] ?? date('Y') + 1) + 1;
                $nextTahun = $nextStartYear . '/' . $nextEndYear;
                $nextSemester = 'Ganjil';
            }
        } else {
            $currentYear = date('Y');
            $nextTahun = $currentYear . '/' . ($currentYear + 1);
        }

        return view('tahun-akademik.create', compact('nextTahun', 'nextSemester'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'string', 'max:9', new UniqueTahunSemesterRule()],
            'semester' => ['required', 'in:Ganjil,Genap', new UniqueTahunSemesterRule()],
            'tanggal_mulai_krs' => 'required|date',
            'tanggal_selesai_krs' => 'required|date|after_or_equal:tanggal_mulai_krs',
            'batas_validasi' => 'nullable|date|after_or_equal:tanggal_selesai_krs',
        ]);

        // Tanggal KRS disimpan sekali, lewat Periode KRS di Kalender Akademik (sekaligus tampil di kalender)
        $ta = DB::transaction(function () use ($validated) {
            $ta = TahunAkademik::create([
                'tahun' => $validated['tahun'], 'semester' => $validated['semester'], 'is_active' => false,
                'tanggal_mulai_krs' => $validated['tanggal_mulai_krs'], 'tanggal_selesai_krs' => $validated['tanggal_selesai_krs'],
            ]);
            $this->sinkronKalender($ta, $validated);
            return $ta;
        });

        return redirect()->route('admin.tahun-akademik.index')->with('success', 'Tahun Akademik berhasil dibuat. ' . $this->ringkasKrs($ta));
    }

    /** Simpan tanggal KRS lewat acara "Periode KRS" di kalender (dibuat bila belum ada). */
    private function sinkronKalender(TahunAkademik $ta, array $v): void
    {
        KalenderPengendali::sinkronDariForm('krs', ['tahun_akademik_id' => $ta->id], 'Periode KRS ' . $ta->label_tagihan,
            $v['tanggal_mulai_krs'], $v['tanggal_selesai_krs'], $v['batas_validasi'] ?? null,
            'Pengisian KRS oleh mahasiswa, dilanjutkan validasi oleh Dosen Wali / Kaprodi. KRS yang ditolak dapat direvisi sampai batas validasi.');
    }

    private function ringkasKrs(TahunAkademik $ta): string
    {
        $m = KalenderPengendali::masaValidasi($ta);
        if (!$m) {
            return '';
        }
        $f = fn ($t) => Carbon::parse($t)->translatedFormat('d M Y');
        return 'Periode KRS tercatat di Kalender Akademik: pengisian ' . $f($m['acara']->tanggal_mulai) . ' – ' . $f($m['acara']->tanggal_selesai)
            . ', validasi & revisi sampai ' . $f($m['batas']) . '.';
    }

    public function edit(TahunAkademik $tahunAkademik): View
    {
        return view('tahun-akademik.edit', compact('tahunAkademik'));
    }

    public function update(Request $request, TahunAkademik $tahunAkademik): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'string', 'max:9', new UniqueTahunSemesterRule($tahunAkademik->id)],
            'semester' => ['required', 'in:Ganjil,Genap', new UniqueTahunSemesterRule($tahunAkademik->id)],
            'tanggal_mulai_krs' => 'required|date',
            'tanggal_selesai_krs' => 'required|date|after_or_equal:tanggal_mulai_krs',
            'batas_validasi' => 'nullable|date|after_or_equal:tanggal_selesai_krs',
        ]);

        // Satu data, dua pintu: tanggal KRS di form ini dan di Kalender Akademik adalah acara yang sama
        DB::transaction(function () use ($tahunAkademik, $validated) {
            $tahunAkademik->update(['tahun' => $validated['tahun'], 'semester' => $validated['semester']]);
            $this->sinkronKalender($tahunAkademik, $validated);
        });
        return redirect()->route('admin.tahun-akademik.index')->with('success', 'Tahun Akademik berhasil diperbarui. ' . $this->ringkasKrs($tahunAkademik));
    }

    public function destroy(TahunAkademik $tahunAkademik): RedirectResponse
    {
        if ($tahunAkademik->is_active) {
            return back()->with('error', 'Tidak dapat menghapus tahun akademik yang sedang aktif.');
        }

        // Semester yang sudah memiliki KRS/nilai tidak boleh dihapus: KHS akan kehilangan semester itu
        // sementara nilainya tetap dihitung di IPK dan transkrip.
        if (DB::table('mahasiswa_mata_kuliah')->where('tahun_akademik_id', $tahunAkademik->id)->exists()) {
            return back()->with('error', 'Tahun akademik ini sudah memiliki data KRS/nilai mahasiswa sehingga tidak dapat dihapus.');
        }

        DB::transaction(function () use ($tahunAkademik) {
            KalenderPengendali::hapusUntukTahunAkademik($tahunAkademik);
            $tahunAkademik->delete();
        });
        return redirect()->route('admin.tahun-akademik.index')->with('success', 'Tahun Akademik berhasil dihapus.');
    }

    public function setActive(TahunAkademik $tahunAkademik): RedirectResponse
    {
        DB::transaction(function () use ($tahunAkademik) {
            TahunAkademik::query()->update(['is_active' => false]);
            $tahunAkademik->update(['is_active' => true]);

            // Salinan mahasiswas.status_krs selalu mencerminkan semester AKTIF. Riwayat status semester lain
            // tetap tersimpan di tabel krs_persetujuans dan tidak ikut terhapus.
            Mahasiswa::where('status_mahasiswa', 'Aktif')->update([
                'status_krs'      => KrsPersetujuan::BELUM,
                'catatan_kaprodi' => null,
            ]);

            KrsPersetujuan::where('tahun_akademik_id', $tahunAkademik->id)
                ->get(['mahasiswa_id', 'status', 'catatan'])
                ->each(function ($p) {
                    Mahasiswa::whereKey($p->mahasiswa_id)->update([
                        'status_krs'      => $p->status,
                        'catatan_kaprodi' => $p->catatan,
                    ]);
                });
        });
        
        event(new TahunAkademikDiaktifkan($tahunAkademik));

        return redirect()->route('admin.tahun-akademik.index')
            ->with('success', "Tahun Akademik {$tahunAkademik->tahun} Semester {$tahunAkademik->semester} berhasil diaktifkan dan status KRS mahasiswa telah disinkronkan.");
    }
}