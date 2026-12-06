<?php

namespace App\Services;

use App\Models\EvaluasiJawaban;
use App\Models\EvaluasiSesi;
use App\Models\KegiatanAkademik;
use App\Models\LogAktivitas;
use App\Models\PmbPeriod;
use App\Models\Role;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Kalender Akademik sebagai panel kendali dan satu-satunya sumber tanggal. Acara berjenis selain "informasi"
 * mengatur perilaku sistem:
 *
 *  - krs          → satu siklus KRS:
 *                     · pengisian: tanggal_mulai–tanggal_selesai (tanggal KRS Tahun Akademik, dibaca CekPeriodeKrsMiddleware)
 *                     · validasi & revisi: tanggal_mulai–batas_validasi (kosong = 7 hari setelah pengisian ditutup).
 *                       Dosen Wali/Kaprodi memvalidasi di rentang ini (Admin selalu bisa), dan mahasiswa yang KRS-nya
 *                       ditolak tetap bisa merevisi walau pengisian sudah ditutup.
 *  - edom         → Sesi Evaluasi Dosen (aktif & rentang tanggal)
 *  - input_nilai  → Dosen hanya dapat menyimpan nilai di rentang ini (Admin selalu bisa)
 *  - pmb          → tanggal buka/tutup Gelombang PMB
 *
 * Form Tahun Akademik, Gelombang PMB, dan Sesi EDOM menyimpan tanggalnya lewat sinkronDariForm(), jadi tanggal cukup
 * diisi sekali di mana saja dan selalu tampil di kalender. Tanggal selesai ikut dihitung (berlaku sampai 23.59 WIT).
 * Saklar "Status KRS = tutup darurat" di Pengaturan tetap menang atas kalender. Bila suatu jenis tidak dijadwalkan,
 * aturan lama berlaku (tidak dibatasi).
 */
class KalenderPengendali
{
    public const JENIS = [
        'informasi'   => 'Informasi (tanpa efek sistem)',
        'krs'         => 'Periode KRS (pengisian, validasi & revisi)',
        'edom'        => 'Periode evaluasi dosen (EDOM)',
        'input_nilai' => 'Periode input nilai dosen',
        'pmb'         => 'Gelombang PMB (buka–tutup pendaftaran)',
    ];

    /** Aturan validasi formulir acara (web & aplikasi memakai aturan yang sama). */
    public const ATURAN = [
        'judul_kegiatan'    => 'required|string|max:255',
        'deskripsi'         => 'nullable|string',
        'tanggal_mulai'     => 'required|date',
        'tanggal_selesai'   => 'required|date|after_or_equal:tanggal_mulai',
        'batas_validasi'    => 'nullable|date|after_or_equal:tanggal_selesai',
        'target_roles'      => 'required|array|min:1',
        'target_roles.*'    => 'exists:roles,id',
        'jenis'             => 'nullable|in:informasi,krs,edom,input_nilai,pmb',
        'tahun_akademik_id' => 'nullable|exists:tahun_akademiks,id',
        'pmb_period_id'     => 'nullable|exists:pmb_periods,id',
    ];

    /** Jenis yang terikat pada satu Tahun Akademik. */
    public const PER_TAHUN_AKADEMIK = ['krs', 'edom', 'input_nilai'];

    /** Lama masa validasi & revisi setelah pengisian KRS ditutup, bila batas validasi tidak diisi. */
    public const TENGGANG_VALIDASI = 7;

    /** Peran sasaran acara yang dibuat otomatis dari form Tahun Akademik / PMB / EDOM. */
    private const PERAN_BAWAAN = [
        'krs'  => ['mahasiswa', 'dosen', 'kaprodi', 'admin'],
        'edom' => ['mahasiswa', 'dosen', 'kaprodi', 'penjaminan_mutu', 'admin'],
        'pmb'  => ['camaba', 'admin'],
    ];

    public static function pengendali(KegiatanAkademik $k): bool
    {
        return ($k->jenis ?? 'informasi') !== 'informasi';
    }

    /** Status acara hari ini: akan_datang | berlangsung | selesai. */
    public static function status(KegiatanAkademik $k): string
    {
        $hari = now()->startOfDay();
        return match (true) {
            $hari->lt(Carbon::parse($k->tanggal_mulai)->startOfDay()) => 'akan_datang',
            $hari->gt(Carbon::parse($k->tanggal_selesai)->startOfDay()) => 'selesai',
            default => 'berlangsung',
        };
    }

    /** Untuk Periode KRS: true bila pengisian sudah ditutup tetapi masa validasi & revisi masih berjalan. */
    public static function masaValidasiBerjalan(KegiatanAkademik $k): bool
    {
        if ($k->jenis !== 'krs') {
            return false;
        }
        $hari = now()->startOfDay();
        return $hari->gt(Carbon::parse($k->tanggal_selesai)->startOfDay()) && $hari->lte(self::batasValidasi($k));
    }

    public static function acara(string $jenis, ?int $tahunAkademikId = null, ?int $pmbPeriodId = null): ?KegiatanAkademik
    {
        return KegiatanAkademik::where('jenis', $jenis)
            ->when($tahunAkademikId, fn ($q) => $q->where('tahun_akademik_id', $tahunAkademikId))
            ->when($pmbPeriodId, fn ($q) => $q->where('pmb_period_id', $pmbPeriodId))
            ->first();
    }

    // ------------------------------------------------------------------ siklus KRS

    /** Hari terakhir validasi & revisi KRS (sampai 23.59 WIT). */
    public static function batasValidasi(KegiatanAkademik $krs): Carbon
    {
        return $krs->batas_validasi
            ? Carbon::parse($krs->batas_validasi)->startOfDay()
            : Carbon::parse($krs->tanggal_selesai)->startOfDay()->addDays(self::TENGGANG_VALIDASI);
    }

    /**
     * Masa validasi & revisi KRS suatu semester, atau null bila Periode KRS-nya belum dijadwalkan di kalender
     * (validasi & revisi tidak dibatasi, seperti aturan lama).
     *
     * @return array{mulai: Carbon, batas: Carbon, acara: KegiatanAkademik}|null
     */
    public static function masaValidasi(?TahunAkademik $ta): ?array
    {
        $k = $ta ? self::acara('krs', $ta->id) : null;
        return $k ? ['mulai' => Carbon::parse($k->tanggal_mulai)->startOfDay(), 'batas' => self::batasValidasi($k), 'acara' => $k] : null;
    }

    /** Mahasiswa yang KRS-nya ditolak boleh merevisi selama masa validasi semester itu masih terbuka. */
    public static function revisiTerbuka(?TahunAkademik $ta): bool
    {
        $m = self::masaValidasi($ta);
        return !$m || now()->startOfDay()->between($m['mulai'], $m['batas']);
    }

    /**
     * Pesan bila aksi dibatasi kalender (null = boleh). Jenis: "validasi_krs" (validasi/hapus MK oleh Dosen Wali &
     * Kaprodi, mengikuti masa validasi Periode KRS) atau "input_nilai".
     */
    public static function alasanDiluarPeriode(string $jenis, ?TahunAkademik $ta): ?string
    {
        if (!$ta) {
            return null;
        }
        $f = fn (Carbon $t) => $t->translatedFormat('d F Y');

        if ($jenis === 'validasi_krs') {
            $m = self::masaValidasi($ta);
            if (!$m) {
                return null;
            }
            $rentang = $f($m['mulai']) . ' – ' . $f($m['batas']);
            $hari = now()->startOfDay();
            return match (true) {
                $hari->lt($m['mulai']) => "Masa validasi KRS {$ta->nama_semester} belum dibuka ({$rentang}).",
                $hari->gt($m['batas']) => "Masa validasi KRS {$ta->nama_semester} sudah ditutup ({$rentang}). Hubungi Admin bila perlu perpanjangan.",
                default                => null,
            };
        }

        $k = self::acara($jenis, $ta->id);
        if (!$k) {
            return null;
        }
        $rentang = $f(Carbon::parse($k->tanggal_mulai)) . ' – ' . $f(Carbon::parse($k->tanggal_selesai));
        return match (self::status($k)) {
            'akan_datang' => "Periode input nilai {$ta->nama_semester} belum dibuka ({$rentang}).",
            'selesai'     => "Periode input nilai {$ta->nama_semester} sudah ditutup ({$rentang}). Hubungi Admin bila perlu perpanjangan.",
            default       => null,
        };
    }

    /**
     * Kewajiban isi EDOM sebelum melihat KHS hanya berlaku selama sesi EDOM berjalan. Bila EDOM berakhir sebelum
     * periode input nilai ditutup, nilai yang masuk sesudahnya bisa dilihat tanpa mengisi EDOM.
     */
    public static function peringatanUrutan(?int $tahunAkademikId, ?string $edomSelesai = null, ?string $nilaiSelesai = null): ?string
    {
        if (!$tahunAkademikId) {
            return null;
        }
        $edomSelesai ??= self::acara('edom', $tahunAkademikId)?->tanggal_selesai?->toDateString();
        $nilaiSelesai ??= self::acara('input_nilai', $tahunAkademikId)?->tanggal_selesai?->toDateString();
        if (!$edomSelesai || !$nilaiSelesai || !Carbon::parse($edomSelesai)->lt(Carbon::parse($nilaiSelesai))) {
            return null;
        }
        return 'Periode EDOM berakhir ' . Carbon::parse($edomSelesai)->translatedFormat('d M Y') . ', sebelum periode input nilai ditutup '
            . Carbon::parse($nilaiSelesai)->translatedFormat('d M Y') . '. Kewajiban mengisi EDOM sebelum melihat KHS hanya berlaku selama EDOM berjalan, '
            . 'jadi nilai yang masuk sesudahnya bisa dilihat tanpa mengisi EDOM. Sebaiknya EDOM berakhir sama dengan atau sesudah input nilai ditutup.';
    }

    // ------------------------------------------------------------------ simpan & terapkan

    /**
     * Validasi tambahan untuk acara pengendali (tidak bentrok, tautan wajib). @return string|null pesan galat
     */
    public static function periksaBentrok(array $data, ?KegiatanAkademik $kecuali = null): ?string
    {
        $jenis = $data['jenis'] ?? 'informasi';
        if ($jenis === 'informasi') {
            return null;
        }
        if (in_array($jenis, self::PER_TAHUN_AKADEMIK, true) && empty($data['tahun_akademik_id'])) {
            return 'Pilih Tahun Akademik yang dikendalikan acara ini.';
        }
        if ($jenis === 'pmb' && empty($data['pmb_period_id'])) {
            return 'Pilih Gelombang PMB yang dikendalikan acara ini.';
        }
        $ada = KegiatanAkademik::where('jenis', $jenis)
            ->when($jenis === 'pmb', fn ($q) => $q->where('pmb_period_id', $data['pmb_period_id']), fn ($q) => $q->where('tahun_akademik_id', $data['tahun_akademik_id']))
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali->id))
            ->first();
        return $ada ? '"' . (self::JENIS[$jenis] ?? $jenis) . '" untuk periode ini sudah dijadwalkan pada acara "' . $ada->judul_kegiatan . '". Ubah acara tersebut saja.' : null;
    }

    /** Terapkan tanggal acara pengendali ke data yang dikendalikannya. */
    public static function terapkan(KegiatanAkademik $k): void
    {
        LogAktivitas::tanpaCatat(function () use ($k) {
            $mulai = Carbon::parse($k->tanggal_mulai)->toDateString();
            $selesai = Carbon::parse($k->tanggal_selesai)->toDateString();

            switch ($k->jenis) {
                case 'krs':
                    TahunAkademik::whereKey($k->tahun_akademik_id)->update(['tanggal_mulai_krs' => $mulai, 'tanggal_selesai_krs' => $selesai]);
                    break;
                case 'pmb':
                    PmbPeriod::whereKey($k->pmb_period_id)->update(['tanggal_buka' => $mulai, 'tanggal_tutup' => $selesai]);
                    break;
                case 'edom':
                    $sesi = $k->evaluasi_sesi_id ? EvaluasiSesi::find($k->evaluasi_sesi_id) : null;
                    $isi = ['nama_sesi' => $k->judul_kegiatan, 'tahun_akademik_id' => $k->tahun_akademik_id, 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai, 'is_active' => true];
                    if ($sesi) {
                        $sesi->update($isi);
                    } else {
                        $sesi = EvaluasiSesi::create($isi);
                        $k->forceFill(['evaluasi_sesi_id' => $sesi->id])->saveQuietly();
                    }
                    break;
            }
        });
    }

    /** Dipanggil saat acara dihapus / berubah jenis: lepaskan kendali tanpa menghapus arsip. */
    public static function lepaskan(KegiatanAkademik $k): void
    {
        if ($k->jenis === 'edom' && $k->evaluasi_sesi_id && ($sesi = EvaluasiSesi::find($k->evaluasi_sesi_id))) {
            LogAktivitas::tanpaCatat(function () use ($sesi) {
                EvaluasiJawaban::where('evaluasi_sesi_id', $sesi->id)->exists() ? $sesi->update(['is_active' => false]) : $sesi->delete();
            });
        }
    }

    /** Normalisasi tautan sesuai jenis (acara informasi tidak menyimpan tautan kendali). */
    public static function dataKendali(array $v): array
    {
        $jenis = $v['jenis'] ?? 'informasi';
        return [
            'jenis'             => $jenis,
            'tahun_akademik_id' => in_array($jenis, self::PER_TAHUN_AKADEMIK, true) ? ($v['tahun_akademik_id'] ?? null) : null,
            'pmb_period_id'     => $jenis === 'pmb' ? ($v['pmb_period_id'] ?? null) : null,
            'batas_validasi'    => $jenis === 'krs' && !empty($v['batas_validasi']) ? Carbon::parse($v['batas_validasi'])->toDateString() : null,
        ];
    }

    /**
     * Buat (tanpa $kegiatan) atau ubah acara, terapkan kendalinya, dan beri tahu peran sasaran untuk acara baru.
     * $beritahu = false dipakai impor massal (cukup satu pemberitahuan ringkasan, bukan satu per acara).
     * "evaluasi_sesi_id" (hanya dari kode, tidak dari formulir) menautkan acara EDOM ke sesi yang sudah ada.
     * @throws ValidationException bila bentrok dengan acara pengendali lain
     */
    public static function simpan(array $validated, ?KegiatanAkademik $kegiatan = null, bool $beritahu = true): KegiatanAkademik
    {
        $kendali = self::dataKendali($validated);
        if ($galat = self::periksaBentrok($kendali, $kegiatan)) {
            throw ValidationException::withMessages(['jenis' => $galat]);
        }
        if ($kendali['batas_validasi'] && Carbon::parse($kendali['batas_validasi'])->lt(Carbon::parse($validated['tanggal_selesai']))) {
            throw ValidationException::withMessages(['batas_validasi' => 'Batas validasi & revisi KRS tidak boleh sebelum pengisian KRS ditutup.']);
        }
        $isi = array_merge([
            'judul_kegiatan'  => $validated['judul_kegiatan'],
            'deskripsi'       => $validated['deskripsi'] ?? null,
            'tanggal_mulai'   => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
        ], $kendali);
        $baru = !$kegiatan;

        $kegiatan = DB::transaction(function () use ($kegiatan, $isi, $kendali, $validated) {
            if ($kegiatan) {
                // Jenis/target kendali berganti → lepaskan kendali lama (mis. sesi EDOM yang dibuat otomatis),
                // kecuali sesi EDOM itu sendiri yang sedang diubah lewat formnya (tetap tertaut ke sesi yang sama)
                $sesiSama = $kendali['jenis'] === 'edom' && !empty($validated['evaluasi_sesi_id'])
                    && (int) $validated['evaluasi_sesi_id'] === (int) $kegiatan->evaluasi_sesi_id;
                if (!$sesiSama && ($kegiatan->jenis !== $kendali['jenis'] || (int) $kegiatan->tahun_akademik_id !== (int) $kendali['tahun_akademik_id'])) {
                    self::lepaskan($kegiatan);
                    $isi['evaluasi_sesi_id'] = null;
                }
            }
            if ($kendali['jenis'] === 'edom' && !empty($validated['evaluasi_sesi_id'])) {
                $isi['evaluasi_sesi_id'] = (int) $validated['evaluasi_sesi_id'];
            }
            if ($kegiatan) {
                $kegiatan->update($isi);
            } else {
                $kegiatan = KegiatanAkademik::create($isi);
            }
            $kegiatan->roles()->sync($validated['target_roles']);
            self::terapkan($kegiatan->fresh());
            return $kegiatan->fresh(['roles', 'tahunAkademik', 'pmbPeriod']);
        });

        if ($baru && $beritahu) {
            $penerima = User::pemegangPeran(array_map('intval', $validated['target_roles']));
            if ($penerima->count() > 0) {
                Notification::send($penerima, new GeneralNotification(
                    'Agenda Akademik Baru',
                    $kegiatan->judul_kegiatan . ' dijadwalkan pada ' . Carbon::parse($kegiatan->tanggal_mulai)->translatedFormat('d F Y'),
                    route('kalender.halaman'),
                    'bi-calendar-event-fill text-dark'
                ));
            }
        }
        return $kegiatan;
    }

    public static function hapus(KegiatanAkademik $kegiatan): void
    {
        self::lepaskan($kegiatan);
        $kegiatan->delete();
    }

    // ------------------------------------------------------------------ pintu kedua: form Tahun Akademik / PMB / EDOM

    /** Peran sasaran bawaan untuk acara yang dibuat otomatis dari form. */
    public static function peranBawaan(string $jenis): array
    {
        return Role::whereIn('name', self::PERAN_BAWAAN[$jenis] ?? ['admin'])->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Form Tahun Akademik / Gelombang PMB / Sesi EDOM menyimpan tanggalnya lewat kalender: acara pengendalinya
     * diperbarui, atau dibuat bila belum ada. Judul, deskripsi & sasaran acara yang sudah ada dipertahankan
     * (kecuali EDOM: judul acara = nama sesi). Tanpa perubahan tanggal, tidak ada yang disimpan.
     *
     * @param array $sasaran ['tahun_akademik_id' => ..] | ['pmb_period_id' => ..] | ['tahun_akademik_id' => .., 'evaluasi_sesi_id' => ..]
     * @throws ValidationException bila bentrok dengan acara pengendali lain
     */
    public static function sinkronDariForm(string $jenis, array $sasaran, string $judul, string $mulai, string $selesai, ?string $batasValidasi = null, ?string $deskripsi = null): KegiatanAkademik
    {
        $acara = match ($jenis) {
            'pmb'   => self::acara('pmb', null, $sasaran['pmb_period_id']),
            'edom'  => KegiatanAkademik::where('jenis', 'edom')->where('evaluasi_sesi_id', $sasaran['evaluasi_sesi_id'])->first(),
            default => self::acara($jenis, $sasaran['tahun_akademik_id']),
        };
        $mulai = Carbon::parse($mulai)->toDateString();
        $selesai = Carbon::parse($selesai)->toDateString();
        $batasValidasi = $batasValidasi ? Carbon::parse($batasValidasi)->toDateString() : null;
        $judulBaru = $jenis === 'edom' || !$acara ? $judul : $acara->judul_kegiatan;

        if ($acara
            && $acara->tanggal_mulai->toDateString() === $mulai
            && $acara->tanggal_selesai->toDateString() === $selesai
            && $acara->batas_validasi?->toDateString() === $batasValidasi
            && $acara->judul_kegiatan === $judulBaru
            && (int) $acara->tahun_akademik_id === (int) ($sasaran['tahun_akademik_id'] ?? $acara->tahun_akademik_id)) {
            return $acara;
        }

        return self::simpan(array_merge($sasaran, [
            'judul_kegiatan'  => $judulBaru,
            'deskripsi'       => $acara ? $acara->deskripsi : $deskripsi,
            'tanggal_mulai'   => $mulai,
            'tanggal_selesai' => $selesai,
            'batas_validasi'  => $batasValidasi,
            'jenis'           => $jenis,
            'target_roles'    => $acara ? $acara->roles()->pluck('roles.id')->all() : self::peranBawaan($jenis),
        ]), $acara, !$acara && Carbon::parse($selesai)->gte(today()));
    }

    /** Hapus acara pengendali milik Tahun Akademik yang dihapus. */
    public static function hapusUntukTahunAkademik(TahunAkademik $ta): void
    {
        KegiatanAkademik::where('tahun_akademik_id', $ta->id)->where('jenis', '!=', 'informasi')->get()->each(fn ($k) => self::hapus($k));
    }

    /**
     * Gabungkan acara lama berjenis "validasi_krs" (sebelum siklus KRS disatukan) ke Periode KRS semesternya:
     * tanggal selesainya menjadi batas validasi, lalu acara itu menjadi informasi. @return int jumlah acara digabung
     */
    public static function gabungkanValidasiLama(): int
    {
        $jumlah = 0;
        foreach (DB::table('kegiatan_akademik')->where('jenis', 'validasi_krs')->get() as $v) {
            $krs = $v->tahun_akademik_id
                ? DB::table('kegiatan_akademik')->where('jenis', 'krs')->where('tahun_akademik_id', $v->tahun_akademik_id)->first()
                : null;
            $catatan = 'Masa validasi KRS kini menyatu dengan agenda Periode KRS.';
            if ($krs) {
                $batas = max(Carbon::parse($v->tanggal_selesai)->toDateString(), Carbon::parse($krs->tanggal_selesai)->toDateString());
                DB::table('kegiatan_akademik')->where('id', $krs->id)->update(['batas_validasi' => $batas]);
                $catatan .= ' Batas validasi & revisi: ' . Carbon::parse($batas)->translatedFormat('d F Y') . '.';
            }
            DB::table('kegiatan_akademik')->where('id', $v->id)->update([
                'jenis' => 'informasi',
                'tahun_akademik_id' => null,
                'deskripsi' => trim(($v->deskripsi ? $v->deskripsi . "\n" : '') . $catatan),
            ]);
            $jumlah++;
        }
        return $jumlah;
    }

    // ------------------------------------------------------------------ penanda untuk form lama

    public static function pengendaliKrs(?TahunAkademik $ta): ?KegiatanAkademik
    {
        return $ta ? self::acara('krs', $ta->id) : null;
    }

    public static function pengendaliPmb(?PmbPeriod $p): ?KegiatanAkademik
    {
        return $p ? self::acara('pmb', null, $p->id) : null;
    }

    public static function pengendaliEdom(?EvaluasiSesi $s): ?KegiatanAkademik
    {
        return $s ? KegiatanAkademik::where('jenis', 'edom')->where('evaluasi_sesi_id', $s->id)->first() : null;
    }
}
