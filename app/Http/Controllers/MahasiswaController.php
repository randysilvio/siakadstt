<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\Dosen;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules;
use App\Exports\MahasiswasExport;
use App\Imports\MahasiswasImport;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use App\Exports\MahasiswaImportTemplateExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function index(Request $request): View
    {
        $query = Mahasiswa::with(['programStudi', 'user.roles'])->latest();

        $query->cariCerdas($request->input('search'), ['nama_lengkap', 'nim', 'nik', 'user.email']);

        if ($request->filled('program_studi_id')) {
            $query->where('program_studi_id', $request->input('program_studi_id'));
        }

        if ($request->filled('angkatan')) {
            $query->where('tahun_masuk', $request->input('angkatan'));
        }

        if ($request->filled('status')) {
            $query->where('status_mahasiswa', $request->input('status'));
        }

        $mahasiswas = $query->halaman(10);
        $program_studis = ProgramStudi::orderBy('nama_prodi')->get();
        $angkatans = Mahasiswa::select('tahun_masuk')->distinct()->orderBy('tahun_masuk', 'desc')->pluck('tahun_masuk');

        $tahunAkademiks = \App\Models\TahunAkademik::orderByDesc('is_active')->orderByDesc('tahun')->orderByDesc('semester')->get();
        $nomorSuratBerikutnya = \App\Models\DokumenTerbit::nomorSuratAktifBerikutnya();

        return view('mahasiswa.index', compact('mahasiswas', 'program_studis', 'angkatans', 'tahunAkademiks', 'nomorSuratBerikutnya'));
    }

    public function create(): View
    {
        $program_studis = ProgramStudi::all();
        $dosens = Dosen::orderBy('nama_lengkap')->get();
        return view('mahasiswa.create', compact('program_studis', 'dosens'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'nim' => 'required|unique:mahasiswas|max:20',
            'program_studi_id' => 'required|exists:program_studis,id',
            'dosen_wali_id' => 'nullable|exists:dosens,id',
            'tahun_masuk' => 'required|digits:4|integer|min:1990',
            'jalur_pendaftaran' => 'nullable|string',
            'nama_lengkap' => 'required|string|max:255',
            'nik' => 'required|digits:16|unique:mahasiswas,nik',
            'nisn' => 'nullable|digits_between:10,12',
            'kewarganegaraan' => 'required|string',
            'tempat_lahir' => 'required|string|max:100',
            'tanggal_lahir' => 'required|date',
            'jenis_kelamin' => 'required|in:L,P',
            'agama' => 'nullable|string',
            'nomor_telepon' => 'nullable|string|max:15',
            'alamat' => 'nullable|string',
            'dusun' => 'nullable|string',
            'rt' => 'nullable|numeric',
            'rw' => 'nullable|numeric',
            'kelurahan' => 'nullable|string',
            'kecamatan' => 'nullable|string',
            'kode_pos' => 'nullable|numeric',
            'jenis_tinggal' => 'nullable|string',
            'alat_transportasi' => 'nullable|string',
            'nama_ibu_kandung' => 'required|string|max:255', 
            'nik_ibu' => 'nullable|digits:16',
            'nik_ayah' => 'nullable|digits:16',
            'nama_ayah' => 'nullable|string',
            'penghasilan_ayah' => 'nullable|string',
            'penghasilan_ibu' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $user = User::create([
                    'name' => $request->nama_lengkap,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                ]);
                
                $user->roles()->attach(\App\Models\Role::where('name', 'mahasiswa')->first());

                $allowedFields = (new Mahasiswa())->getFillable();
                $mahasiswaData = $request->only($allowedFields);
                $mahasiswaData['user_id'] = $user->id;
                $mahasiswaData['status_mahasiswa'] = 'Aktif';

                Mahasiswa::create($mahasiswaData);
            });

            return redirect()->route('admin.mahasiswa.index')->with('success', 'Data mahasiswa lengkap berhasil disimpan!');
            
        } catch (\Exception $e) {
            Log::error('Gagal menambah Mahasiswa: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan sistem saat menyimpan data mahasiswa. Detail kesalahan telah dicatat di log sistem.');
        }
    }

    public function show(Mahasiswa $mahasiswa): RedirectResponse
    {
        return redirect()->route('admin.mahasiswa.edit', $mahasiswa);
    }

    public function edit(Mahasiswa $mahasiswa): View
    {
        $program_studis = ProgramStudi::all();
        $dosens = Dosen::orderBy('nama_lengkap')->get();
        return view('mahasiswa.edit', compact('mahasiswa', 'program_studis', 'dosens'));
    }

    public function update(Request $request, Mahasiswa $mahasiswa): RedirectResponse
    {
        $rules = [
            'nim' => 'required|max:20|unique:mahasiswas,nim,' . $mahasiswa->id,
            'nik' => 'required|digits:16|unique:mahasiswas,nik,' . $mahasiswa->id,
            'nama_lengkap' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $mahasiswa->user_id],
            'program_studi_id' => 'required|exists:program_studis,id',
            'tahun_masuk' => 'required|digits:4',
            'nama_ibu_kandung' => 'required|string', 
            // Hanya status baku; status lama non-baku tetap boleh dipertahankan apa adanya
            'status_mahasiswa' => ['required', 'string', \Illuminate\Validation\Rule::in(array_merge(Mahasiswa::STATUS, [$mahasiswa->status_mahasiswa]))],
            'tanggal_lulus' => 'nullable|date|required_if:status_mahasiswa,Lulus',
            'nik_ayah' => 'nullable|digits:16',
            'nik_ibu' => 'nullable|digits:16',
        ];

        if ($request->filled('password')) {
            $rules['password'] = ['required', 'confirmed', Rules\Password::defaults()];
        }

        $request->validate($rules);
    
        try {
            DB::transaction(function () use ($request, $mahasiswa) {
                $allowedFields = $mahasiswa->getFillable();
                $data = $request->only($allowedFields);
                unset($data['user_id'], $data['status_krs']);

                if (($data['status_mahasiswa'] ?? '') !== 'Lulus') {
                    $data['tanggal_lulus'] = null;
                }

                $mahasiswa->update($data);
        
                if ($mahasiswa->user) {
                    $userData = [
                        'name' => $request->nama_lengkap,
                        'email' => $request->email,
                    ];
                    if ($request->filled('password')) {
                        $userData['password'] = Hash::make($request->password);
                    }
                    $mahasiswa->user->update($userData);
                }
            });
        
            return redirect()->route('admin.mahasiswa.index')->with('success', 'Data mahasiswa berhasil diperbarui!');
            
        } catch (\Exception $e) {
            Log::error('Gagal memperbarui Mahasiswa: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan sistem saat memperbarui data mahasiswa. Detail kesalahan telah dicatat di log sistem.');
        }
    }

    public function destroy(Mahasiswa $mahasiswa): RedirectResponse
    {
        if ($alasan = $mahasiswa->alasanTidakBisaDihapus()) {
            return redirect()->route('admin.mahasiswa.index')->with('error', $alasan);
        }
        if ($mahasiswa->user && ($alasan = $mahasiswa->user->alasanAkunTidakBisaDihapus())) {
            return redirect()->route('admin.mahasiswa.index')->with('error', $alasan);
        }

        try {
            DB::transaction(function () use ($mahasiswa) {
                $user = $mahasiswa->user;
                // Hapus profil dulu, baru akun (FK mahasiswas.user_id kini RESTRICT)
                $mahasiswa->delete();
                if ($user) {
                    $user->roles()->detach();
                    $user->delete();
                }
            });

            return redirect()->route('admin.mahasiswa.index')->with('success', 'Data mahasiswa berhasil dihapus!');
            
        } catch (\Exception $e) {
            Log::error('Gagal menghapus Mahasiswa: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal menghapus data. Pastikan mahasiswa tidak memiliki riwayat nilai, pembayaran, atau perwalian yang mengunci penghapusan.');
        }
    }

    public function export(Request $request)
    {
        $search = $request->input('search');
        $program_studi_id = $request->input('program_studi_id');
        return Excel::download(new MahasiswasExport($search, $program_studi_id), 'mahasiswa.xlsx');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => 'required|mimes:xlsx,xls,csv,txt']);

        try {
            \App\Models\LogAktivitas::tanpaCatat(fn () => Excel::import(new MahasiswasImport, $request->file('file')));
            \App\Models\LogAktivitas::catat('impor', 'Mengimpor data mahasiswa dari berkas ' . $request->file('file')->getClientOriginalName());
        } catch (ExcelValidationException $e) {
            $failures = $e->failures();
            $errorMessages = [];
            foreach ($failures as $failure) {
                $errorMessages[] = "Baris " . $failure->row() . ": " . implode(', ', $failure->errors());
            }
            return redirect()->route('admin.mahasiswa.index')->with('error', 'Gagal mengimpor data: ' . implode(' | ', $errorMessages));
        } catch (\Exception $e) {
            return redirect()->route('admin.mahasiswa.index')->with('error', \App\Support\PesanImpor::dari($e));
        }
        
        return redirect()->route('admin.mahasiswa.index')->with('success', 'Data mahasiswa berhasil diimpor!');
    }

    public function downloadImportTemplate()
    {
        return Excel::download(new MahasiswaImportTemplateExport(), 'template-impor-mahasiswa.xlsx');
    }

    public function cetakAktif(Request $request)
    {
        $periodeAktif = \App\Models\TahunAkademik::where('is_active', true)->first();

        if (!$periodeAktif) {
            return redirect()->back()->with('error', 'Tidak ada Tahun Akademik yang aktif saat ini.');
        }

        $query = Mahasiswa::with('programStudi')
            ->where('status_mahasiswa', 'Aktif')
            ->whereHas('mataKuliahs', function ($q) use ($periodeAktif) {
                $q->where('mahasiswa_mata_kuliah.tahun_akademik_id', $periodeAktif->id);
            });

        if ($request->filled('angkatan')) {
            $query->where('tahun_masuk', $request->input('angkatan'));
        }
        if ($request->filled('program_studi_id')) {
            $query->where('program_studi_id', $request->input('program_studi_id'));
        }

        $mahasiswas = $query->orderBy('nim', 'asc')->get();
        $angkatan = $request->input('angkatan') ?? 'Semua Angkatan';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('mahasiswa.pdf_aktif', compact('mahasiswas', 'periodeAktif', 'angkatan'))
               ->setPaper('a4', 'portrait');
        
        return $pdf->stream('Mahasiswa_Aktif_' . str_replace('/', '-', $periodeAktif->tahun) . '_' . $angkatan . '.pdf');
    }

    public function cetakSuratAktif(Request $request, Mahasiswa $mahasiswa)
    {
        $periodeAktif = \App\Models\TahunAkademik::where('is_active', true)->first();

        if (!$periodeAktif) {
            return redirect()->back()->with('error', 'Tidak ada Tahun Akademik yang aktif saat ini.');
        }

        if ($mahasiswa->status_mahasiswa !== 'Aktif') {
            return redirect()->back()->with('error', 'Mahasiswa tersebut tidak berstatus aktif, surat tidak dapat dicetak.');
        }

        $kembali = fn (string $pesan) => redirect()->route('admin.mahasiswa.index', ['search' => $mahasiswa->nim])->with('error', $pesan);

        $nomorSurat = trim((string) $request->input('nomor_surat'));
        $keperluan = trim(strip_tags((string) $request->input('keperluan')));

        if ($nomorSurat === '' || $keperluan === '') {
            return $kembali('Nomor indeks surat dan keperluan wajib diisi.');
        }
        if (mb_strlen($nomorSurat) > 30 || !preg_match('/^[A-Za-z0-9.\-]+$/', $nomorSurat)) {
            return $kembali('Nomor indeks surat hanya boleh berisi huruf, angka, titik, atau tanda hubung (maks. 30 karakter), mis. 015.');
        }
        $keperluan = mb_substr($keperluan, 0, 500);

        // Satu nomor indeks hanya untuk satu mahasiswa per tahun (mahasiswa yang sama boleh cetak ulang)
        if ($pemakai = \App\Models\DokumenTerbit::pemakaiNomorSuratAktif($nomorSurat, $mahasiswa->id)) {
            $pemilik = optional($pemakai->mahasiswa)->nama_lengkap ?? 'mahasiswa lain';
            return $kembali("Nomor surat {$nomorSurat} tahun ini sudah dipakai untuk {$pemilik} (" . $pemakai->created_at->format('d/m/Y') . '). Gunakan nomor berikutnya: ' . \App\Models\DokumenTerbit::nomorSuratAktifBerikutnya() . '.');
        }

        $tokenDokumen = \App\Models\DokumenTerbit::terbitkan('SURATAKTIF', $mahasiswa, [
            'nomor_surat' => (string) $nomorSurat,
            'semester'    => $periodeAktif->nama_semester,
            'keperluan'   => (string) $keperluan,
            'tanggal'     => now()->toDateString(),
        ])->kode;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('mahasiswa.pdf_surat_aktif', compact('mahasiswa', 'periodeAktif', 'nomorSurat', 'keperluan', 'tokenDokumen'))
               ->setPaper('a4', 'portrait');
        
        return $pdf->stream('Surat_Keterangan_Aktif_' . $mahasiswa->nim . '.pdf');
    }

    /** Arsip Surat Keterangan Aktif Kuliah yang sudah dicetak (dari registri dokumen terbit) — hanya baca. */
    public function riwayatSuratAktif(Request $request): View
    {
        $tahunTersedia = \App\Models\DokumenTerbit::where('jenis', 'SURATAKTIF')
            ->pluck('created_at')->map(fn ($t) => (int) $t->format('Y'))
            ->push((int) now()->format('Y'))->unique()->sortDesc()->values();

        $tahun = (int) $request->input('tahun', now()->format('Y'));

        $query = \App\Models\DokumenTerbit::with(['mahasiswa.programStudi', 'penerbit'])
            ->where('jenis', 'SURATAKTIF')
            ->whereYear('created_at', $tahun)
            ->latest();

        $query->cariCerdas($request->input('search'), ['kode', 'ringkasan', 'mahasiswa.nama_lengkap', 'mahasiswa.nim']);

        $surats = $query->halaman(25);
        $nomorBerikutnya = \App\Models\DokumenTerbit::nomorSuratAktifBerikutnya($tahun);
        $singkatanPt = strtoupper(str_replace(' ', '-', \App\Models\Pengaturan::get('singkatan_kampus', 'STT GPI PAPUA')));

        return view('mahasiswa.riwayat_surat_aktif', compact('surats', 'tahun', 'tahunTersedia', 'nomorBerikutnya', 'singkatanPt'));
    }
}