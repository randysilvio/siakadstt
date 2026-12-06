<?php

namespace App\Services;

use App\Models\KalenderImpor as RiwayatImpor;
use App\Models\KegiatanAkademik;
use App\Models\LogAktivitas;
use App\Models\PmbPeriod;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Notifications\GeneralNotification;
use App\Support\TanggalIndonesia;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as TanggalExcel;

/**
 * Impor Kalender Akademik dari Excel, tabel yang ditempel, atau poster (dibaca AI).
 *
 * Alur aman:
 *  1. Sumber diurai menjadi "kandidat" acara. TIDAK ADA yang disimpan pada tahap ini.
 *  2. Admin memeriksa pratinjau: tanggal, jenis acara, dan dampaknya ke sistem (KRS, input nilai, PMB, EDOM).
 *     Jenis pengendali hanya disarankan bila sasarannya (Tahun Akademik / Gelombang PMB) benar-benar ada.
 *  3. Simpan dalam satu transaksi lewat KalenderPengendali::simpan — jalur yang sama dengan input manual,
 *     jadi efeknya ke sistem identik. Nilai sebelumnya dicadangkan sehingga impor bisa dibatalkan utuh.
 */
class KalenderImpor
{
    public const MAKS_BARIS = 150;

    // ------------------------------------------------------------------ 1. sumber → baris mentah

    /** @return array{baris: array, judul_dokumen: ?string} */
    public static function dariExcel(UploadedFile $berkas): array
    {
        $buku = IOFactory::load($berkas->getRealPath());
        $lembar = $buku->getActiveSheet();
        $tabel = [];
        foreach ($lembar->getRowIterator() as $baris) {
            $sel = [];
            $iter = $baris->getCellIterator();
            $iter->setIterateOnlyExistingCells(false);
            foreach ($iter as $c) {
                $nilai = $c->getValue();
                if ($nilai !== null && $nilai !== '' && is_numeric($nilai) && TanggalExcel::isDateTime($c)) {
                    $nilai = TanggalExcel::excelToDateTimeObject($nilai)->format('Y-m-d');
                } elseif ($nilai instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
                    $nilai = $nilai->getPlainText();
                } else {
                    $nilai = is_scalar($nilai) ? (string) $c->getFormattedValue() : '';
                }
                $sel[] = $nilai;
            }
            $tabel[] = $sel;
            if (count($tabel) > self::MAKS_BARIS + 30) {
                break;
            }
        }
        return self::dariTabel($tabel);
    }

    /** Teks yang disalin dari Excel/Word/Google Sheets (kolom dipisah Tab). */
    public static function dariTeks(string $teks): array
    {
        $teks = str_replace(["\r\n", "\r"], "\n", trim($teks));
        $tabel = [];
        if (str_contains($teks, "\t")) {
            // fgetcsv memahami sel bertanda kutip yang berisi baris baru (salinan dari Excel)
            $h = fopen('php://memory', 'r+');
            fwrite($h, $teks);
            rewind($h);
            while (($baris = fgetcsv($h, 0, "\t", '"', '')) !== false) {
                $tabel[] = $baris;
            }
            fclose($h);
        } else {
            // tanpa Tab: anggap kolom dipisah " | " atau tiga spasi lebih
            foreach (explode("\n", $teks) as $baris) {
                $tabel[] = preg_split('/\s*\|\s*|\s{3,}/u', trim($baris, " |"));
            }
        }
        return self::dariTabel($tabel);
    }

    /**
     * Tabel 2D → baris mentah {no, kegiatan, rincian[], waktu, ket}.
     * Baris lanjutan (butir "•", atau baris tanpa tanggal & tanpa nomor) digabung ke baris sebelumnya.
     * @return array{baris: array, judul_dokumen: ?string}
     */
    public static function dariTabel(array $tabel): array
    {
        $tabel = array_values(array_filter(array_map(
            fn ($b) => array_map(fn ($s) => trim(str_replace("\xC2\xA0", ' ', (string) $s)), (array) $b),
            $tabel
        ), fn ($b) => implode('', $b) !== ''));

        [$kepala, $kolom] = self::cariKepala($tabel);
        $judulDokumen = $kepala > 0 ? implode(' ', array_map(fn ($b) => implode(' ', array_filter($b)), array_slice($tabel, 0, $kepala))) : null;

        $baris = [];
        foreach (array_slice($tabel, $kepala + ($kolom['kepala'] ? 1 : 0)) as $b) {
            $ambil = fn ($k) => $kolom[$k] !== null ? trim($b[$kolom[$k]] ?? '') : '';
            $kegiatan = $ambil('kegiatan');
            $waktu = $ambil('waktu');
            if ($waktu === '' && ($ambil('mulai') !== '' || $ambil('selesai') !== '')) {
                $waktu = trim($ambil('mulai') . ' - ' . $ambil('selesai'), ' -');
            }
            $no = $ambil('no');
            if ($kegiatan === '' && $waktu === '') {
                continue;
            }

            $baris_ = preg_split('/\n+/u', $kegiatan);
            $judul = trim((string) array_shift($baris_));
            $rincian = array_values(array_filter(array_map([self::class, 'bersihkanButir'],
                array_merge($baris_, preg_split('/\n+/u', $ambil('rincian'))))));

            $butir = (bool) preg_match('/^\s*[•·▪●\-\*]/u', $judul);
            $tanpaTanggal = $waktu === '' || TanggalIndonesia::urai($waktu, (int) date('Y'))['galat'] !== null;
            if ($baris && ($butir || ($tanpaTanggal && $no === '' && $waktu === ''))) {
                $akhir = array_key_last($baris);
                $baris[$akhir]['rincian'] = array_merge($baris[$akhir]['rincian'], array_filter([self::bersihkanButir($judul)]), $rincian);
                continue;
            }

            $baris[] = [
                'no' => $no,
                'kegiatan' => rtrim($judul, ': '),
                'rincian' => $rincian,
                'waktu' => $waktu,
                'ket' => $ambil('ket'),
                'jenis' => $ambil('jenis'),
            ];
            if (count($baris) >= self::MAKS_BARIS) {
                break;
            }
        }

        return ['baris' => $baris, 'judul_dokumen' => $judulDokumen ?: null];
    }

    private static function bersihkanButir(string $s): string
    {
        return trim(preg_replace('/^\s*[•·▪●\-\*]+\s*/u', '', $s));
    }

    /** Cari baris kepala tabel & posisi kolom. Tanpa kepala: tebak dari isi. */
    private static function cariKepala(array $tabel): array
    {
        $pola = [
            'no' => '/^(no\.?|nomor|#)$/i',
            'kegiatan' => '/kegiatan|acara|agenda|uraian|nama\s+kegiatan/i',
            'rincian' => '/rincian|deskripsi|catatan/i',
            'mulai' => '/mulai|awal|dari/i',
            'selesai' => '/selesai|akhir|sampai/i',
            'waktu' => '/waktu|tanggal|tgl|jadwal|pelaksanaan/i',
            'ket' => '/^ket|keterangan|status/i',
            'jenis' => '/^jenis/i',
        ];
        foreach (array_slice($tabel, 0, 15, true) as $i => $b) {
            $kolom = array_fill_keys(array_keys($pola), null);
            foreach ($b as $j => $sel) {
                foreach ($pola as $k => $p) {
                    if ($kolom[$k] === null && $sel !== '' && mb_strlen($sel) <= 60 && preg_match($p, $sel)) {
                        // "Tanggal Mulai" → mulai, bukan waktu
                        if ($k === 'waktu' && preg_match($pola['mulai'], $sel) || $k === 'waktu' && preg_match($pola['selesai'], $sel)) {
                            continue;
                        }
                        $kolom[$k] = $j;
                        break;
                    }
                }
            }
            if ($kolom['kegiatan'] !== null && ($kolom['waktu'] !== null || $kolom['mulai'] !== null)) {
                return [$i, $kolom + ['kepala' => true]];
            }
        }

        // tanpa kepala: kolom tanggal = paling banyak teks tanggal; kegiatan = teks terpanjang
        $lebar = max(array_map('count', $tabel ?: [[]]));
        $skorTanggal = $panjang = $angka = array_fill(0, max($lebar, 1), 0);
        foreach (array_slice($tabel, 0, 40) as $b) {
            foreach ($b as $j => $sel) {
                if ($sel === '') {
                    continue;
                }
                if (TanggalIndonesia::urai($sel, (int) date('Y'))['galat'] === null) {
                    $skorTanggal[$j]++;
                }
                $panjang[$j] += mb_strlen($sel);
                if (preg_match('/^\d{1,3}\.?$/', $sel)) {
                    $angka[$j]++;
                }
            }
        }
        $waktu = array_search(max($skorTanggal), $skorTanggal, true);
        $panjangTanpaWaktu = $panjang;
        $panjangTanpaWaktu[$waktu] = -1;
        $kegiatan = array_search(max($panjangTanpaWaktu), $panjangTanpaWaktu, true);
        $no = max($angka) > 0 ? array_search(max($angka), $angka, true) : null;
        $ket = null;
        foreach (range(0, $lebar - 1) as $j) {
            if (!in_array($j, [$waktu, $kegiatan, $no], true)) {
                $ket = $j;
                break;
            }
        }
        return [0, ['no' => $no, 'kegiatan' => $kegiatan, 'rincian' => null, 'waktu' => $waktu, 'mulai' => null, 'selesai' => null, 'ket' => $ket, 'jenis' => null, 'kepala' => false]];
    }

    // ------------------------------------------------------------------ 2. baris mentah → kandidat acara

    /**
     * @return array{kandidat: array, konteks: array}
     */
    public static function susunKandidat(array $mentah, ?string $judulDokumen = null): array
    {
        $teksSemua = $judulDokumen . ' ' . implode(' ', array_column($mentah, 'kegiatan'));
        $taDokumen = self::taDariTeks((string) $judulDokumen) ?? self::taDariTeks($teksSemua);
        $taDokumenModel = $taDokumen ? self::cariTa($taDokumen) : null;
        $tahunBawaan = $taDokumen ? (int) ($taDokumen['semester'] === 'Genap' ? $taDokumen['tahun2'] : $taDokumen['tahun1']) : self::tahunTerbanyak($mentah);

        $kandidat = [];
        foreach ($mentah as $urut => $b) {
            $libur = (bool) preg_match('/libur/i', $b['ket'] ?? '');
            $urai = TanggalIndonesia::urai($b['waktu'], $tahunBawaan);
            $deskripsi = $b['rincian'] ? '• ' . implode("\n• ", $b['rincian']) : null;
            if ($libur) {
                $deskripsi = trim('Hari libur.' . ($deskripsi ? "\n" . $deskripsi : ''));
            }

            $segmen = $urai['segmen'] ?: [['mulai' => null, 'selesai' => null, 'label' => null]];
            foreach ($segmen as $s) {
                $judul = $b['kegiatan'] . ($s['label'] && count($segmen) > 1 ? ' (' . $s['label'] . ')' : '');
                $baris = [
                    'impor' => $urai['galat'] === null,
                    'sumber_no' => $b['no'] !== '' ? $b['no'] : (string) ($urut + 1),
                    'judul' => mb_substr($judul, 0, 255),
                    'deskripsi' => $deskripsi,
                    'mulai' => $s['mulai']?->toDateString(),
                    'selesai' => $s['selesai']?->toDateString(),
                    'waktu_asli' => $b['waktu'],
                    'libur' => $libur,
                    'jenis' => 'informasi',
                    'tahun_akademik_id' => null,
                    'pmb_period_id' => null,
                    'batas_validasi' => null,
                    'catatan' => array_merge($urai['catatan'], $urai['galat'] ? ['Waktu tidak terbaca: ' . $urai['galat'] . ' Isi tanggal secara manual.'] : []),
                ];
                if (!$libur && $s['mulai']) {
                    $baris = self::sarankanJenis($baris, $b, $s, $taDokumenModel);
                }
                $kandidat[] = $baris;
            }
        }
        $kandidat = self::gabungkanValidasiKeKrs($kandidat);

        return [
            'kandidat' => $kandidat,
            'konteks' => [
                'ta_teks' => $taDokumen ? $taDokumen['tahun1'] . '/' . $taDokumen['tahun2'] . ' ' . $taDokumen['semester'] : null,
                'ta_id' => $taDokumenModel?->id,
            ],
        ];
    }

    /** Jenis pengendali hanya disarankan bila sasarannya ada dan rentangnya masuk akal. */
    private static function sarankanJenis(array $baris, array $b, array $s, ?TahunAkademik $taDokumen): array
    {
        $teks = mb_strtolower($b['kegiatan'] . ' ' . implode(' ', $b['rincian']));
        $jenis = match (true) {
            // baris gabungan "Pengisian & Validasi KRS" = satu siklus KRS, jadi pola KRS diperiksa lebih dulu
            (bool) preg_match('/her\s*-?\s*registrasi|pengisian\s+krs|pengambilan\s*(?:&|dan)?\s*(?:pengisian\s+)?krs/u', $teks) => 'krs',
            (bool) preg_match('/validasi\s+krs|persetujuan\s+krs/u', $teks) => 'validasi_krs',
            (bool) preg_match('/\bedom\b|evaluasi\s+(?:kinerja\s+)?dosen|evaluasi\s+pembelajaran/u', $teks) => 'edom',
            (bool) preg_match('/(?:pemasukan|input|penginputan|pengisian|entri|pengumpulan)\s+nilai/u', $teks) => 'input_nilai',
            (bool) preg_match('/(?:pendaftaran|penerimaan)\s+mahasiswa\s+baru|^pmb\b/u', $teks)
                && !preg_match('/ujian|pengumuman|orientasi|umpt|tes\b/u', $teks) => 'pmb',
            default => null,
        };
        if (!$jenis) {
            return $baris;
        }

        // Masa validasi KRS bukan agenda pengendali tersendiri: digabung ke Periode KRS semesternya (lihat gabungkanValidasiKeKrs)
        if ($jenis === 'validasi_krs') {
            $taBaris = self::taDariTeks($b['kegiatan'] . ' ' . implode(' ', $b['rincian']));
            $baris['validasi_ta'] = ($taBaris ? self::cariTa($taBaris) : $taDokumen)?->id;
            return $baris;
        }
        $nama = KalenderPengendali::JENIS[$jenis];

        // "Batas …" satu hari: bila dijadikan periode, fitur hanya terbuka pada hari itu → jangan disarankan otomatis
        if ($jenis !== 'pmb' && $s['mulai']->equalTo($s['selesai']) && preg_match('/\bbatas\b/u', $teks)) {
            $baris['catatan'][] = 'Bisa dijadikan "' . $nama . '", tetapi baris ini hanya satu hari (batas akhir). Bila dipilih, atur dulu tanggal mulainya.';
            return $baris;
        }

        if ($jenis === 'pmb') {
            $gel = $s['label'] && preg_match('/([ivx]+|\d+)$/i', $s['label'], $m) ? TanggalIndonesia::angkaGelombang($m[1]) : 1;
            $tahun = (int) $s['selesai']->year;
            $calon = PmbPeriod::where('tahun_pmb', $tahun)->get()
                ->filter(fn ($p) => preg_match('/(\d+|\b[ivx]+\b)\s*$/i', trim($p->nama_gelombang), $mm) && TanggalIndonesia::angkaGelombang($mm[1]) === $gel);
            if ($calon->count() === 1) {
                $baris['jenis'] = 'pmb';
                $baris['pmb_period_id'] = $calon->first()->id;
            } else {
                $baris['catatan'][] = 'Gelombang PMB ' . TanggalIndonesia::romawi($gel) . ' tahun ' . $tahun . ' belum ada di menu PMB, jadi disimpan sebagai informasi. Buat gelombangnya dulu bila pendaftaran ingin dibuka/ditutup otomatis.';
            }
            return $baris;
        }

        $taBaris = self::taDariTeks($b['kegiatan'] . ' ' . implode(' ', $b['rincian']));
        $ta = $taBaris ? self::cariTa($taBaris) : $taDokumen;
        if ($ta) {
            $baris['jenis'] = $jenis;
            $baris['tahun_akademik_id'] = $ta->id;
        } else {
            $label = $taBaris ? $taBaris['tahun1'] . '/' . $taBaris['tahun2'] . ' ' . $taBaris['semester'] : 'untuk semester ini';
            $baris['catatan'][] = 'Cocok untuk "' . $nama . '", tetapi Tahun Akademik ' . $label . ' belum dibuat, jadi disimpan sebagai informasi. Buat Tahun Akademiknya dulu lalu ubah jenis acara ini.';
        }
        return $baris;
    }

    /**
     * Baris "Validasi KRS": tanggal selesainya menjadi batas validasi & revisi Periode KRS semester yang sama di impor ini.
     * Barisnya sendiri tetap diimpor sebagai informasi.
     */
    private static function gabungkanValidasiKeKrs(array $kandidat): array
    {
        foreach (array_keys($kandidat) as $i) {
            if (!array_key_exists('validasi_ta', $kandidat[$i])) {
                continue;
            }
            $taId = $kandidat[$i]['validasi_ta'];
            unset($kandidat[$i]['validasi_ta']);
            $v = $kandidat[$i];

            $krs = null;
            foreach ($kandidat as $j => $k) {
                if ($k['jenis'] === 'krs' && $taId && (int) $k['tahun_akademik_id'] === (int) $taId) {
                    $krs = $j;
                    break;
                }
            }
            if ($krs !== null && $v['selesai'] && $kandidat[$krs]['selesai'] && $v['selesai'] >= $kandidat[$krs]['selesai']) {
                $kandidat[$krs]['batas_validasi'] = $v['selesai'];
                $kandidat[$krs]['catatan'][] = 'Batas validasi & revisi diambil dari baris ' . $v['sumber_no'] . ' ("' . mb_strimwidth($v['judul'], 0, 60, '…') . '").';
                $kandidat[$i]['catatan'][] = 'Masa validasi KRS kini bagian dari Periode KRS (baris ' . $kandidat[$krs]['sumber_no'] . '): tanggal selesai baris ini dipakai sebagai batas validasi & revisi, dan baris ini disimpan sebagai informasi.';
            } else {
                $kandidat[$i]['catatan'][] = 'Masa validasi KRS kini bagian dari agenda Periode KRS. Isi tanggal selesai baris ini pada kolom "Batas validasi" di baris Periode KRS semester tersebut'
                    . ' (bila kosong, otomatis ' . KalenderPengendali::TENGGANG_VALIDASI . ' hari setelah pengisian KRS ditutup).';
            }
        }
        return $kandidat;
    }

    /** "T.A 2026/2027 … Genap" → [tahun1, tahun2, semester] */
    private static function taDariTeks(string $teks): ?array
    {
        if (!preg_match('/(20\d{2})\s*\/\s*(20\d{2})/u', $teks, $m)) {
            return null;
        }
        // semester terdekat dengan tahun ajaran yang disebut
        $pos = mb_strpos($teks, $m[0]);
        $sekitar = mb_strtolower(mb_substr($teks, max(0, $pos - 60), 120));
        $semester = str_contains($sekitar, 'genap') ? 'Genap' : (str_contains($sekitar, 'ganjil') ? 'Ganjil' : null);
        return $semester ? ['tahun1' => $m[1], 'tahun2' => $m[2], 'semester' => $semester] : null;
    }

    private static function cariTa(array $ta): ?TahunAkademik
    {
        return TahunAkademik::where('tahun', $ta['tahun1'] . '/' . $ta['tahun2'])->where('semester', $ta['semester'])->first();
    }

    private static function tahunTerbanyak(array $mentah): int
    {
        preg_match_all('/20\d{2}/', implode(' ', array_column($mentah, 'waktu')), $m);
        if (!$m[0]) {
            return (int) date('Y');
        }
        $hitung = array_count_values($m[0]);
        arsort($hitung);
        return (int) array_key_first($hitung);
    }

    // ------------------------------------------------------------------ 3. analisis (pratinjau & sebelum simpan)

    /** Rapikan isian formulir pratinjau menjadi kandidat. */
    public static function dariFormulir(array $rows): array
    {
        $hasil = [];
        foreach (array_slice(array_values($rows), 0, self::MAKS_BARIS * 2) as $r) {
            $hasil[] = [
                'impor' => !empty($r['impor']),
                'sumber_no' => mb_substr((string) ($r['sumber_no'] ?? ''), 0, 10),
                'judul' => trim(mb_substr((string) ($r['judul'] ?? ''), 0, 255)),
                'deskripsi' => trim((string) ($r['deskripsi'] ?? '')) ?: null,
                'mulai' => $r['mulai'] ?? null,
                'selesai' => $r['selesai'] ?? null,
                'waktu_asli' => mb_substr((string) ($r['waktu_asli'] ?? ''), 0, 255),
                'libur' => !empty($r['libur']),
                'jenis' => array_key_exists($r['jenis'] ?? '', KalenderPengendali::JENIS) ? $r['jenis'] : 'informasi',
                'tahun_akademik_id' => ($r['tahun_akademik_id'] ?? '') !== '' ? (int) $r['tahun_akademik_id'] : null,
                'pmb_period_id' => ($r['pmb_period_id'] ?? '') !== '' ? (int) $r['pmb_period_id'] : null,
                'batas_validasi' => ($r['batas_validasi'] ?? '') !== '' ? mb_substr((string) $r['batas_validasi'], 0, 10) : null,
                'catatan' => array_values(array_filter(explode("\n", (string) ($r['catatan'] ?? '')))),
            ];
        }
        return $hasil;
    }

    /**
     * Tambahkan status, galat, peringatan, dan dampak ke tiap kandidat.
     * status: baru | perbarui (mengganti acara pengendali yang sudah ada) | duplikat (sudah ada persis)
     */
    public static function analisis(array $kandidat): array
    {
        $taSemua = TahunAkademik::get()->keyBy('id');
        $pmbSemua = PmbPeriod::get()->keyBy('id');
        $terpakai = [];

        // tahun "pusat" impor untuk mendeteksi salah ketik tahun
        $tanggal = collect($kandidat)->pluck('mulai')->filter()->map(fn ($t) => Carbon::parse($t)->timestamp)->sort()->values();
        $median = $tanggal->count() ? Carbon::createFromTimestamp($tanggal[intdiv($tanggal->count(), 2)]) : null;

        foreach ($kandidat as $i => &$k) {
            $k['galat'] = [];
            $k['peringatan'] = [];
            $k['status'] = 'baru';
            $k['acara_lama_id'] = null;
            $k['dampak'] = null;

            if ($k['judul'] === '') {
                $k['galat'][] = 'Judul kegiatan wajib diisi.';
            }
            $mulai = self::tanggalSah($k['mulai']);
            $selesai = self::tanggalSah($k['selesai']);
            if (!$mulai || !$selesai) {
                $k['galat'][] = 'Tanggal mulai dan selesai wajib diisi.';
            } elseif ($mulai->gt($selesai)) {
                $k['galat'][] = 'Tanggal selesai harus sama atau setelah tanggal mulai.';
            } elseif ($median && abs($mulai->diffInDays($median, false)) > 270) {
                $k['peringatan'][] = 'Tanggal ini jauh dari agenda lain (' . $mulai->translatedFormat('d M Y') . '). Mungkin salah ketik tahun — periksa dengan dokumen asli.';
            }

            $jenis = $k['jenis'];
            $ta = $k['tahun_akademik_id'] ? $taSemua->get($k['tahun_akademik_id']) : null;
            $pmb = $k['pmb_period_id'] ? $pmbSemua->get($k['pmb_period_id']) : null;
            if (in_array($jenis, KalenderPengendali::PER_TAHUN_AKADEMIK, true) && !$ta) {
                $k['galat'][] = 'Pilih Tahun Akademik yang dikendalikan acara ini.';
            }
            if ($jenis === 'pmb' && !$pmb) {
                $k['galat'][] = 'Pilih Gelombang PMB yang dikendalikan acara ini.';
            }
            $batas = null;
            if ($jenis !== 'krs') {
                $k['batas_validasi'] = null;
            } elseif (!empty($k['batas_validasi'])) {
                $batas = self::tanggalSah($k['batas_validasi']);
                if (!$batas) {
                    $k['galat'][] = 'Batas validasi & revisi tidak valid.';
                } elseif ($selesai && $batas->lt($selesai)) {
                    $k['galat'][] = 'Batas validasi & revisi tidak boleh sebelum pengisian KRS ditutup.';
                }
            }

            // duplikat persis (judul & tanggal mulai sama)
            if ($mulai && $k['judul'] !== '') {
                $sama = KegiatanAkademik::whereRaw('LOWER(TRIM(judul_kegiatan)) = ?', [mb_strtolower($k['judul'])])
                    ->whereDate('tanggal_mulai', $mulai->toDateString())->first();
                if ($sama) {
                    $k['status'] = 'duplikat';
                    $k['acara_lama_id'] = $sama->id;
                }
            }

            if ($jenis !== 'informasi' && empty($k['galat'])) {
                $kunci = $jenis . ':' . ($jenis === 'pmb' ? $pmb->id : $ta->id);
                if ($k['impor'] && isset($terpakai[$kunci])) {
                    $k['galat'][] = '"' . KalenderPengendali::JENIS[$jenis] . '" untuk periode yang sama sudah dipakai baris ' . $terpakai[$kunci] . '. Satu periode hanya boleh punya satu acara pengendali.';
                }
                if ($k['impor']) {
                    $terpakai[$kunci] = $k['sumber_no'];
                }

                // periode ini sudah punya acara pengendali → acara itu yang diperbarui (bukan dibuat kembar)
                $lama = KalenderPengendali::acara($jenis, $jenis === 'pmb' ? null : $ta->id, $jenis === 'pmb' ? $pmb->id : null);
                if ($lama) {
                    $k['status'] = $k['status'] === 'duplikat' && (int) $k['acara_lama_id'] === $lama->id ? 'duplikat' : 'perbarui';
                    $k['acara_lama_id'] = $lama->id;
                }
                [$k['dampak'], $peringatan] = self::dampak($jenis, $mulai, $selesai, $ta, $pmb, $lama, $batas);
                $k['peringatan'] = array_merge($k['peringatan'], $peringatan);
            }
        }
        unset($k);

        // Urutan EDOM vs input nilai per semester, memakai tanggal dari impor ini atau yang sudah tersimpan
        $selesaiPer = [];
        foreach ($kandidat as $k) {
            if ($k['impor'] && !$k['galat'] && in_array($k['jenis'], ['edom', 'input_nilai'], true)) {
                $selesaiPer[$k['tahun_akademik_id']][$k['jenis']] = $k['selesai'];
            }
        }
        foreach ($kandidat as &$k) {
            if ($k['impor'] && !$k['galat'] && $k['jenis'] === 'edom'
                && ($awas = KalenderPengendali::peringatanUrutan($k['tahun_akademik_id'], $selesaiPer[$k['tahun_akademik_id']]['edom'] ?? null, $selesaiPer[$k['tahun_akademik_id']]['input_nilai'] ?? null))) {
                $k['peringatan'][] = $awas;
            }
        }
        unset($k);

        return $kandidat;
    }

    private static function tanggalSah($t): ?Carbon
    {
        if (!$t || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $t)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('Y-m-d', $t)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{0: string, 1: array<int,string>} kalimat dampak & peringatan */
    private static function dampak(string $jenis, Carbon $mulai, Carbon $selesai, ?TahunAkademik $ta, ?PmbPeriod $pmb, ?KegiatanAkademik $lama, ?Carbon $batas = null): array
    {
        $f = fn ($a, $b) => $a && $b ? Carbon::parse($a)->translatedFormat('d M Y') . ' – ' . Carbon::parse($b)->translatedFormat('d M Y') : 'belum diatur';
        $baru = $f($mulai, $selesai);
        $hari = now()->startOfDay();
        $peringatan = [];
        $sudahLewat = $selesai->lt($hari);
        $belumMulai = $mulai->gt($hari);

        switch ($jenis) {
            case 'krs':
                $kalimat = 'Pengisian KRS ' . $ta->nama_semester . ': ' . $f($ta->tanggal_mulai_krs, $ta->tanggal_selesai_krs) . ' → ' . $baru;
                if ($ta->is_active && $sudahLewat) {
                    $peringatan[] = 'Tahun akademik ini sedang AKTIF dan rentang pengisian sudah lewat: mahasiswa langsung tidak bisa mengisi/mengubah KRS (kecuali yang KRS-nya ditolak, selama masa validasi & revisi).';
                } elseif ($ta->is_active && $belumMulai) {
                    $peringatan[] = 'Tahun akademik ini sedang AKTIF: pengisian KRS akan tertutup sampai ' . $mulai->translatedFormat('d M Y') . '.';
                }
                // validasi & revisi: sejak KRS dibuka sampai batas validasi
                $batasEfektif = $batas ?? $selesai->copy()->addDays(KalenderPengendali::TENGGANG_VALIDASI);
                $kalimat .= '; validasi & revisi ' . ($lama ? 's.d. ' . KalenderPengendali::batasValidasi($lama)->translatedFormat('d M Y') : 'tidak dibatasi')
                    . ' → s.d. ' . $batasEfektif->translatedFormat('d M Y') . ($batas ? '' : ' (otomatis ' . KalenderPengendali::TENGGANG_VALIDASI . ' hari)');
                if ($ta->is_active && $batasEfektif->lt($hari)) {
                    $peringatan[] = 'Tahun akademik ini sedang AKTIF dan batas validasi sudah lewat: Dosen Wali/Kaprodi langsung tidak bisa memvalidasi KRS (Admin tetap bisa).';
                }
                break;
            case 'pmb':
                $kalimat = 'Pendaftaran PMB ' . $pmb->nama_gelombang . ' (' . $pmb->tahun_pmb . '): ' . $f($pmb->tanggal_buka, $pmb->tanggal_tutup) . ' → ' . $baru;
                if ($pmb->is_active && $sudahLewat) {
                    $peringatan[] = 'Gelombang ini sedang aktif dan rentangnya sudah lewat: pendaftaran langsung tertutup.';
                }
                break;
            case 'edom':
                $kalimat = 'Sesi Evaluasi Dosen ' . $ta->nama_semester . ' ' . ($lama ? 'diubah' : 'dibuat') . ', aktif ' . $baru;
                break;
            default: // input_nilai
                $kalimat = 'Dosen hanya bisa menyimpan nilai ' . $ta->nama_semester . ': ' . ($lama ? $f($lama->tanggal_mulai, $lama->tanggal_selesai) : 'tidak dibatasi') . ' → ' . $baru;
                if ($ta->is_active && ($sudahLewat || $belumMulai)) {
                    $peringatan[] = 'Tahun akademik ini sedang AKTIF: fitur ini akan ' . ($sudahLewat ? 'langsung terkunci' : 'terkunci sampai ' . $mulai->translatedFormat('d M Y')) . ' bagi dosen (Admin tetap bisa).';
                }
        }
        return [$kalimat, $peringatan];
    }

    // ------------------------------------------------------------------ 4. simpan

    /**
     * Simpan kandidat bertanda "impor" yang lolos analisis, dalam satu transaksi.
     * @param array $kandidat hasil analisis()
     */
    public static function simpan(array $kandidat, array $peranIds, string $sumber, ?string $namaBerkas = null): RiwayatImpor
    {
        $dipilih = array_values(array_filter($kandidat, fn ($k) => $k['impor']));

        $impor = DB::transaction(function () use ($dipilih, $peranIds, $sumber, $namaBerkas) {
            $cadangan = ['acara' => [], 'ta' => [], 'pmb' => []];
            $idBaru = [];
            $jumlahPerbarui = 0;

            LogAktivitas::tanpaCatat(function () use ($dipilih, $peranIds, &$cadangan, &$idBaru, &$jumlahPerbarui) {
                foreach ($dipilih as $k) {
                    // acara pengendali yang sudah ada untuk periode ini diperbarui; acara informasi selalu dibuat baru
                    $lama = $k['jenis'] !== 'informasi' && $k['acara_lama_id'] ? KegiatanAkademik::with('roles')->find($k['acara_lama_id']) : null;
                    if ($lama && !isset($cadangan['acara'][$lama->id])) {
                        $cadangan['acara'][$lama->id] = self::potretAcara($lama);
                    }
                    if ($k['jenis'] === 'krs' && !isset($cadangan['ta'][$k['tahun_akademik_id']])) {
                        $ta = TahunAkademik::find($k['tahun_akademik_id']);
                        $cadangan['ta'][$ta->id] = ['sebelum' => [$ta->getRawOriginal('tanggal_mulai_krs'), $ta->getRawOriginal('tanggal_selesai_krs')]];
                    }
                    if ($k['jenis'] === 'pmb' && !isset($cadangan['pmb'][$k['pmb_period_id']])) {
                        $p = PmbPeriod::find($k['pmb_period_id']);
                        $cadangan['pmb'][$p->id] = ['sebelum' => [$p->getRawOriginal('tanggal_buka'), $p->getRawOriginal('tanggal_tutup')]];
                    }

                    $acara = KalenderPengendali::simpan([
                        'judul_kegiatan' => $k['judul'],
                        'deskripsi' => $k['deskripsi'],
                        'tanggal_mulai' => $k['mulai'],
                        'tanggal_selesai' => $k['selesai'],
                        'jenis' => $k['jenis'],
                        'tahun_akademik_id' => $k['tahun_akademik_id'],
                        'pmb_period_id' => $k['pmb_period_id'],
                        'batas_validasi' => $k['batas_validasi'] ?? null,
                        // acara lama yang diperbarui tetap memakai sasaran perannya sendiri
                        'target_roles' => ($lama && $lama->roles->isNotEmpty()) ? $lama->roles->pluck('id')->all() : $peranIds,
                    ], $lama, false);

                    if ($lama) {
                        $jumlahPerbarui++;
                    } else {
                        $idBaru[] = $acara->id;
                    }
                }

                // catat nilai sesudah impor, agar pembatalan tidak menimpa perubahan manual berikutnya
                foreach ($cadangan['ta'] as $id => &$c) {
                    $ta = TahunAkademik::find($id);
                    $c['sesudah'] = [$ta->getRawOriginal('tanggal_mulai_krs'), $ta->getRawOriginal('tanggal_selesai_krs')];
                }
                unset($c);
                foreach ($cadangan['pmb'] as $id => &$c) {
                    $p = PmbPeriod::find($id);
                    $c['sesudah'] = [$p->getRawOriginal('tanggal_buka'), $p->getRawOriginal('tanggal_tutup')];
                }
                unset($c);
            });

            $impor = RiwayatImpor::create([
                'user_id' => Auth::id(),
                'sumber' => $sumber,
                'nama_berkas' => $namaBerkas ? mb_substr($namaBerkas, 0, 250) : null,
                'jumlah_baru' => count($idBaru),
                'jumlah_diperbarui' => $jumlahPerbarui,
                'kegiatan_baru' => $idBaru,
                'cadangan' => $cadangan,
            ]);
            LogAktivitas::catat('impor', 'Mengimpor kalender akademik (' . (RiwayatImpor::SUMBER[$sumber] ?? $sumber) . '): '
                . count($idBaru) . ' agenda baru, ' . $jumlahPerbarui . ' diperbarui');

            return $impor;
        });

        // satu pemberitahuan ringkasan, bukan satu per acara
        if ($impor->jumlah_baru > 0 && $peranIds) {
            $penerima = User::pemegangPeran(array_map('intval', $peranIds));
            if ($penerima->count() > 0) {
                Notification::send($penerima, new GeneralNotification(
                    'Kalender Akademik Diperbarui',
                    $impor->jumlah_baru . ' agenda baru ditambahkan ke Kalender Akademik.',
                    route('kalender.halaman'),
                    'bi-calendar-event-fill text-dark'
                ));
            }
        }

        return $impor;
    }

    private static function potretAcara(KegiatanAkademik $k): array
    {
        return [
            'judul_kegiatan' => $k->judul_kegiatan,
            'deskripsi' => $k->deskripsi,
            'tanggal_mulai' => Carbon::parse($k->tanggal_mulai)->toDateString(),
            'tanggal_selesai' => Carbon::parse($k->tanggal_selesai)->toDateString(),
            'batas_validasi' => $k->batas_validasi?->toDateString(),
            'jenis' => $k->jenis ?? 'informasi',
            'tahun_akademik_id' => $k->tahun_akademik_id,
            'pmb_period_id' => $k->pmb_period_id,
            'target_roles' => $k->roles->pluck('id')->all(),
        ];
    }

    // ------------------------------------------------------------------ 5. batalkan

    /** @return array{dihapus: int, dipulihkan: int, dilewati: array<int,string>} */
    public static function batalkan(RiwayatImpor $impor): array
    {
        $laporan = ['dihapus' => 0, 'dipulihkan' => 0, 'dilewati' => []];

        DB::transaction(function () use ($impor, &$laporan) {
            LogAktivitas::tanpaCatat(function () use ($impor, &$laporan) {
                $cadangan = $impor->cadangan ?? [];

                // 1) tanggal KRS / PMB: pulihkan hanya bila masih sama dengan hasil impor (tidak diubah manual sesudahnya)
                foreach ($cadangan['ta'] ?? [] as $id => $c) {
                    $ta = TahunAkademik::find($id);
                    if (!$ta) {
                        continue;
                    }
                    if ([$ta->getRawOriginal('tanggal_mulai_krs'), $ta->getRawOriginal('tanggal_selesai_krs')] == $c['sesudah']) {
                        $ta->update(['tanggal_mulai_krs' => $c['sebelum'][0], 'tanggal_selesai_krs' => $c['sebelum'][1]]);
                    } else {
                        $laporan['dilewati'][] = 'Tanggal KRS ' . $ta->nama_semester . ' sudah diubah setelah impor, jadi dibiarkan.';
                    }
                }
                foreach ($cadangan['pmb'] ?? [] as $id => $c) {
                    $p = PmbPeriod::find($id);
                    if (!$p) {
                        continue;
                    }
                    if ([$p->getRawOriginal('tanggal_buka'), $p->getRawOriginal('tanggal_tutup')] == $c['sesudah']) {
                        $p->update(['tanggal_buka' => $c['sebelum'][0], 'tanggal_tutup' => $c['sebelum'][1]]);
                    } else {
                        $laporan['dilewati'][] = 'Tanggal ' . $p->nama_gelombang . ' sudah diubah setelah impor, jadi dibiarkan.';
                    }
                }

                // 2) acara yang dibuat impor dihapus (sesi EDOM otomatis ikut dilepas)
                foreach (KegiatanAkademik::whereIn('id', $impor->kegiatan_baru ?? [])->get() as $k) {
                    KalenderPengendali::hapus($k);
                    $laporan['dihapus']++;
                }

                // 3) acara lama yang diperbarui dikembalikan seperti semula
                foreach ($cadangan['acara'] ?? [] as $id => $data) {
                    $k = KegiatanAkademik::find($id);
                    if (!$k) {
                        $laporan['dilewati'][] = 'Acara "' . $data['judul_kegiatan'] . '" sudah dihapus, jadi tidak dipulihkan.';
                        continue;
                    }
                    try {
                        KalenderPengendali::simpan($data, $k, false);
                        $laporan['dipulihkan']++;
                    } catch (\Illuminate\Validation\ValidationException $e) {
                        $laporan['dilewati'][] = 'Acara "' . $data['judul_kegiatan'] . '" tidak bisa dipulihkan: ' . collect($e->errors())->flatten()->first();
                    }
                }
            });

            $impor->update(['dibatalkan_at' => now(), 'dibatalkan_oleh' => Auth::id()]);
            LogAktivitas::catat('impor', 'Membatalkan impor kalender akademik #' . $impor->id . ': ' . $laporan['dihapus'] . ' agenda dihapus, ' . $laporan['dipulihkan'] . ' dipulihkan');
        });

        return $laporan;
    }
}
