<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KalenderImpor as RiwayatImpor;
use App\Models\PmbPeriod;
use App\Models\Role;
use App\Models\TahunAkademik;
use App\Services\KalenderImpor;
use App\Services\KalenderPembacaPoster;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/** Impor Kalender Akademik: unggah → pratinjau & periksa dampak → simpan (bisa dibatalkan). */
class KalenderImporController extends Controller
{
    public function form()
    {
        return view('kalender.impor.form', [
            'riwayat' => RiwayatImpor::with(['user', 'pembatal'])->latest()->take(10)->get(),
            'posterAktif' => KalenderPembacaPoster::aktif(),
        ]);
    }

    /** Urai sumber dan tampilkan pratinjau. Belum ada yang disimpan. */
    public function pratinjau(Request $request)
    {
        $request->validate([
            'sumber' => 'required|in:excel,teks,poster',
            'berkas' => 'required_if:sumber,excel|nullable|file|mimes:xlsx,xls,csv|max:5120',
            'teks' => 'required_if:sumber,teks|nullable|string|max:100000',
            'poster' => 'required_if:sumber,poster|nullable|file|mimes:jpg,jpeg,png,webp|max:10240',
        ], [
            'berkas.required_if' => 'Pilih berkas Excel yang akan diimpor.',
            'teks.required_if' => 'Tempelkan tabel kalender terlebih dahulu.',
            'poster.required_if' => 'Pilih gambar poster kalender.',
            'berkas.mimes' => 'Berkas harus berformat .xlsx, .xls, atau .csv.',
            'poster.mimes' => 'Poster harus berupa gambar JPG, PNG, atau WEBP.',
        ]);

        $sumber = $request->input('sumber');
        $gambar = null;
        $namaBerkas = null;
        try {
            if ($sumber === 'excel') {
                $namaBerkas = $request->file('berkas')->getClientOriginalName();
                $hasil = KalenderImpor::dariExcel($request->file('berkas'));
            } elseif ($sumber === 'teks') {
                $hasil = KalenderImpor::dariTeks($request->input('teks'));
            } else {
                $namaBerkas = $request->file('poster')->getClientOriginalName();
                $hasil = KalenderPembacaPoster::baca($request->file('poster'));
                $gambar = $hasil['gambar'];
            }
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([$sumber === 'excel' ? 'berkas' : ($sumber === 'poster' ? 'poster' : 'teks') => $e->getMessage()]);
        } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception) {
            throw ValidationException::withMessages(['berkas' => 'Berkas Excel tidak bisa dibaca. Pastikan formatnya .xlsx dan tidak terkunci kata sandi.']);
        }

        if (!$hasil['baris']) {
            throw ValidationException::withMessages([$sumber === 'excel' ? 'berkas' : ($sumber === 'poster' ? 'poster' : 'teks')
                => 'Tidak ada baris kegiatan yang terbaca. Pastikan tabel memiliki kolom Kegiatan dan Waktu (lihat template).']);
        }

        $susun = KalenderImpor::susunKandidat($hasil['baris'], $hasil['judul_dokumen']);
        if (!array_filter($susun['kandidat'], fn ($k) => $k['mulai'])) {
            throw ValidationException::withMessages([$sumber === 'excel' ? 'berkas' : ($sumber === 'poster' ? 'poster' : 'teks')
                => 'Tidak ada tanggal yang terbaca. Pastikan ada kolom Waktu berisi tanggal seperti "11–15 Januari 2027" (lihat template).']);
        }
        $kandidat = KalenderImpor::analisis($susun['kandidat']);
        // yang sudah ada persis tidak dicentang secara bawaan
        foreach ($kandidat as &$k) {
            if ($k['status'] === 'duplikat') {
                $k['impor'] = false;
            }
        }
        unset($k);

        return $this->tampilPratinjau($kandidat, [
            'sumber' => $sumber,
            'nama_berkas' => $namaBerkas,
            'konteks' => $susun['konteks'],
            'judul_dokumen' => $hasil['judul_dokumen'],
            'gambar' => $gambar,
            'peran' => Role::where('name', '!=', 'camaba')->pluck('id')->all(),
        ]);
    }

    public function simpan(Request $request)
    {
        // Halaman ini selalu kembali ke pratinjau (bukan redirect "back" ke URL POST), jadi validasinya manual.
        if (!is_array($request->input('rows')) || !$request->input('rows')) {
            return redirect()->route('admin.kalender.impor.form')->with('error', 'Data pratinjau tidak lengkap. Silakan ulangi impor.');
        }
        $sumber = in_array($request->input('sumber'), ['excel', 'teks', 'poster'], true) ? $request->input('sumber') : 'teks';
        $peran = Role::whereIn('id', array_map('intval', (array) $request->input('peran', [])))->pluck('id')->all();
        $request->merge(['sumber' => $sumber, 'peran' => $peran, 'nama_berkas' => mb_substr((string) $request->input('nama_berkas'), 0, 255) ?: null]);

        $kandidat = KalenderImpor::analisis(KalenderImpor::dariFormulir($request->input('rows')));
        $dipilih = array_filter($kandidat, fn ($k) => $k['impor']);
        $adaGalat = (bool) array_filter($dipilih, fn ($k) => $k['galat']);
        $adaPengendali = (bool) array_filter($dipilih, fn ($k) => $k['jenis'] !== 'informasi');
        $gambar = preg_match('#^data:image/jpeg;base64,[A-Za-z0-9+/=]+$#', (string) $request->input('gambar')) && strlen($request->input('gambar')) < 4_000_000
            ? $request->input('gambar') : null;
        $ulang = fn (?string $pesanGalat, int $status) => $this->tampilPratinjau($kandidat, [
            'sumber' => $sumber,
            'nama_berkas' => $request->input('nama_berkas'),
            'konteks' => ['ta_teks' => mb_substr((string) $request->input('konteks_ta_teks'), 0, 60) ?: null, 'ta_id' => null],
            'judul_dokumen' => $request->input('judul_dokumen'),
            'gambar' => $gambar,
            'peran' => $peran,
            'pesanGalat' => $pesanGalat,
        ], $status);

        // "Periksa ulang": hitung ulang status & dampak setelah admin mengubah isian, tanpa menyimpan
        if ($request->boolean('periksa')) {
            return $ulang(null, 200);
        }

        $pesan = null;
        if (!$dipilih) {
            $pesan = 'Tidak ada baris yang dicentang untuk diimpor.';
        } elseif ($adaGalat) {
            $pesan = 'Masih ada baris bertanda merah. Perbaiki atau hilangkan centangnya.';
        } elseif (!$peran) {
            $pesan = 'Pilih minimal satu peran yang dapat melihat agenda hasil impor.';
        } elseif ($adaPengendali && !$request->boolean('setuju_dampak')) {
            $pesan = 'Centang pernyataan bahwa Anda sudah memeriksa dampak ke sistem.';
        }
        if ($pesan) {
            return $ulang($pesan, 422);
        }

        try {
            $impor = KalenderImpor::simpan($kandidat, $peran, $sumber, $request->input('nama_berkas'));
        } catch (ValidationException $e) {
            return $ulang('Impor dibatalkan, tidak ada yang tersimpan: ' . collect($e->errors())->flatten()->first(), 422);
        }

        return redirect()->route('admin.kalender.impor.form')->with('success',
            'Impor selesai: ' . $impor->jumlah_baru . ' agenda baru' . ($impor->jumlah_diperbarui ? ', ' . $impor->jumlah_diperbarui . ' acara pengendali diperbarui' : '')
            . '. Bila ada yang keliru, gunakan tombol "Batalkan impor" di riwayat.');
    }

    public function batalkan(RiwayatImpor $impor)
    {
        if (!$impor->bisaDibatalkan()) {
            return back()->with('error', $impor->dibatalkan_at ? 'Impor ini sudah dibatalkan.' : 'Hanya impor terakhir yang bisa dibatalkan. Batalkan impor yang lebih baru terlebih dahulu.');
        }
        $laporan = KalenderImpor::batalkan($impor);

        return back()->with('success', 'Impor #' . $impor->id . ' dibatalkan: ' . $laporan['dihapus'] . ' agenda dihapus'
            . ($laporan['dipulihkan'] ? ', ' . $laporan['dipulihkan'] . ' acara dikembalikan seperti semula' : '') . '.'
            . ($laporan['dilewati'] ? ' Catatan: ' . implode(' ', $laporan['dilewati']) : ''));
    }

    /** Template Excel dengan kolom yang sama seperti tabel kalender akademik biasa. */
    public function template()
    {
        $buku = new Spreadsheet();
        $lembar = $buku->getActiveSheet()->setTitle('Kalender');
        $lembar->setCellValue('A1', 'KALENDER AKADEMIK SEMESTER GENAP TA. 2026/2027');
        $lembar->mergeCells('A1:E1');
        $lembar->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $kepala = ['No', 'Kegiatan', 'Rincian (opsional, satu butir per baris)', 'Waktu', 'Ket'];
        $lembar->fromArray($kepala, null, 'A3');
        $lembar->getStyle('A3:E3')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $lembar->getStyle('A3:E3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E293B');

        $contoh = [
            [1, 'Her Registrasi Semester Genap T.A 2026/2027', "Pembayaran Uang Kuliah\nPengambilan & Pengisian KRS", '11–15 Januari 2027', 'Siap'],
            [2, 'Pembukaan Kuliah Semester Genap (Kuliah Perdana)', '', '18 Januari 2027', 'Siap'],
            [3, 'Hari Raya Suci Nyepi', '', '8 Maret 2027', 'Libur'],
            [4, 'Ujian Tengah Semester (UTS) Genap', '', '10–14 Mei 2027', 'Siap'],
            [5, 'Pendaftaran Mahasiswa Baru', '', "3 Desember 2026–12 Juni 2027 (Gel I)\n16 Juni–11 Juli 2027 (Gel II)", 'Siap'],
            [6, 'Pemasukan Nilai oleh Dosen', '', '1–18 Juni 2027', 'Siap'],
        ];
        $lembar->fromArray($contoh, null, 'A4');
        foreach (['A' => 6, 'B' => 52, 'C' => 40, 'D' => 38, 'E' => 10] as $kol => $lebar) {
            $lembar->getColumnDimension($kol)->setWidth($lebar);
        }
        $lembar->getStyle('A4:E200')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

        $petunjuk = $buku->createSheet()->setTitle('Petunjuk');
        $baris = [
            'PETUNJUK IMPOR KALENDER AKADEMIK',
            '',
            '1. Isi sheet "Kalender" mulai baris 4. Baris judul (baris 1) boleh diubah; sebut semester & tahun akademiknya, mis. "Semester Genap TA. 2026/2027".',
            '2. Kolom Waktu ditulis seperti biasa: "11–15 Januari 2027", "5 & 6 Februari 2027", "19 Juni–25 Juli 2027", atau "2027-01-11".',
            '   Satu sel boleh berisi beberapa rentang (satu per baris), mis. gelombang PMB: "… (Gel I)" dan "… (Gel II)". Tiap rentang menjadi agenda terpisah.',
            '3. Kolom Ket berisi "Libur" untuk hari libur. Hari libur selalu disimpan sebagai informasi (tidak mengubah sistem).',
            '4. Agenda yang bisa mengatur sistem dikenali otomatis dari judulnya, lalu WAJIB Anda periksa di halaman pratinjau sebelum disimpan:',
            '   - Her Registrasi / Pengisian KRS  → Periode KRS: membuka/menutup pengisian KRS mahasiswa',
            '   - Validasi KRS                    → bukan agenda tersendiri: tanggal selesainya menjadi batas validasi & revisi Periode KRS',
            '                                        (tanpa baris ini, batasnya otomatis 7 hari setelah pengisian KRS ditutup)',
            '   - Pemasukan / Input Nilai         → membatasi kapan dosen bisa menyimpan nilai (beri rentang, bukan satu hari "batas")',
            '   - Evaluasi Dosen / EDOM            → membuka sesi evaluasi dosen',
            '   - Pendaftaran Mahasiswa Baru      → membuka/menutup gelombang PMB',
            '   Tahun Akademik & Gelombang PMB-nya harus sudah dibuat di SIAKAD; bila belum, agenda disimpan sebagai informasi saja.',
            '5. Tidak ada yang tersimpan sebelum Anda menekan "Simpan" di halaman pratinjau. Setelah disimpan, impor masih bisa dibatalkan dari riwayat impor.',
        ];
        foreach ($baris as $i => $teks) {
            $petunjuk->setCellValue('A' . ($i + 1), $teks);
        }
        $petunjuk->getStyle('A1')->getFont()->setBold(true);
        $petunjuk->getColumnDimension('A')->setWidth(130);
        $buku->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, 'template-kalender-akademik.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function tampilPratinjau(array $kandidat, array $data, int $status = 200)
    {
        // "2026/2027 Genap" → apakah Tahun Akademiknya sudah ada (dihitung ulang tiap tampil)
        $taTeks = $data['konteks']['ta_teks'] ?? null;
        if ($taTeks && preg_match('#^(\d{4}/\d{4}) (Ganjil|Genap)$#', $taTeks, $m)) {
            $data['konteks']['ta_id'] = TahunAkademik::where('tahun', $m[1])->where('semester', $m[2])->value('id');
        }

        return response()->view('kalender.impor.pratinjau', array_merge($data, [
            'kandidat' => $kandidat,
            'roles' => Role::orderBy('name')->get(),
            'tahunAkademiks' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'pmbPeriods' => PmbPeriod::orderByDesc('tahun_pmb')->orderBy('nama_gelombang')->get(),
        ]), $status);
    }
}
