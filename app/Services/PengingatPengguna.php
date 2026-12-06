<?php

namespace App\Services;

use App\Http\Middleware\CekPeriodeKrsMiddleware;
use App\Http\Middleware\CekStatusPembayaranMiddleware;
use App\Models\KrsPersetujuan;
use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Pengingat ringan untuk setiap pengguna, ditampilkan sebagai satu baris tipis di bawah menu (partials/_pengingat_pengguna).
 * Hanya hal yang perlu DITINDAKLANJUTI pengguna itu sendiri, dengan tenggat bila ada; paling banyak 3 butir.
 * Hasil di-cache per pengguna 5 menit agar tidak membebani setiap halaman.
 *
 * Butir: ['kunci', 'tingkat' => 'info'|'perhatian', 'ikon', 'teks', 'tautan', 'aksi'].
 */
class PengingatPengguna
{
    public const MAKS = 3;
    public const MENIT_CACHE = 5;

    /** @return list<array{kunci: string, tingkat: string, ikon: string, teks: string, tautan: ?string, aksi: ?string}> */
    public function untuk(User $user): array
    {
        return Cache::remember("pengingat-pengguna.{$user->id}", now()->addMinutes(self::MENIT_CACHE), function () use ($user) {
            try {
                return $this->susun($user);
            } catch (\Throwable $e) {
                report($e);
                return [];
            }
        });
    }

    public static function lupakan(int $userId): void
    {
        Cache::forget("pengingat-pengguna.{$userId}");
    }

    private function susun(User $user): array
    {
        $ta = TahunAkademik::where('is_active', true)->first();
        $butir = [];

        // Salinan sendiri (bukan relasi akun yang sedang login): status EDOM di-memo per instance, jadi pengingat
        // tidak boleh "mengunci" nilai yang nanti dibaca controller pada request yang sama.
        if ($user->hasRole('mahasiswa') && ($mhs = $user->mahasiswa()->first())) {
            $butir = array_merge($butir, $this->mahasiswa($mhs, $ta));
        }
        if ($user->dosen) {
            $butir = array_merge($butir, $this->dosen($user, $ta));
        }
        if ($user->hasRole('keuangan')) {
            $butir = array_merge($butir, $this->keuangan());
        }
        if ($user->hasRole('admin')) {
            $butir = array_merge($butir, $this->admin($ta));
        }

        // Yang perlu perhatian lebih dulu; butir kembar (mis. dosen yang juga kaprodi) dibuang
        $butir = collect($butir)->unique('kunci')->sortBy(fn ($b) => $b['tingkat'] === 'perhatian' ? 0 : 1)->values();
        return $butir->take(self::MAKS)->all();
    }

    // ------------------------------------------------------------------ mahasiswa

    private function mahasiswa(Mahasiswa $m, ?TahunAkademik $ta): array
    {
        if ($m->status_mahasiswa !== 'Aktif' || !$ta) {
            return [];
        }
        $butir = [];
        $hari = now()->startOfDay();
        $mulai = $ta->tanggal_mulai_krs ? Carbon::parse($ta->tanggal_mulai_krs)->startOfDay() : null;
        $selesai = $ta->tanggal_selesai_krs ? Carbon::parse($ta->tanggal_selesai_krs)->startOfDay() : null;
        $status = $m->statusKrsPada($ta->id);
        $keadaan = CekPeriodeKrsMiddleware::keadaan($ta, $m);
        $tertahan = CekStatusPembayaranMiddleware::alasanTertahan($m);
        $krsSegera = $mulai && $hari->lt($mulai) && $hari->diffInDays($mulai) <= 7;

        if ($m->status_evaluasi === 'belum_isi') {
            $sesi = \App\Models\EvaluasiSesi::berjalan()->orderByDesc('tanggal_mulai')->first();
            $butir[] = $this->butir('edom', 'perhatian', 'bi-clipboard-check',
                'Isi Evaluasi Dosen (EDOM)' . ($sesi ? ' sebelum ' . $this->tgl($sesi->tanggal_selesai) : '') . '. KRS dan KHS terbuka setelah EDOM selesai.',
                route('evaluasi.index'), 'Isi EDOM');
        }

        if ($tertahan && ($keadaan['buka'] || $krsSegera)) {
            $butir[] = $this->butir('bayar', 'perhatian', 'bi-wallet2',
                'Selesaikan pembayaran agar KRS bisa diisi' . ($selesai ? ' (pengisian ditutup ' . $this->tgl($selesai) . ')' : '') . '.',
                route('pembayaran.riwayat'), 'Lihat tagihan');
        }

        if ($keadaan['revisi'] || ($status === KrsPersetujuan::DITOLAK && $keadaan['buka'])) {
            $batas = $keadaan['batas_revisi'] ?? KalenderPengendali::masaValidasi($ta)['batas'] ?? $selesai;
            $butir[] = $this->butir('krs-ditolak', 'perhatian', 'bi-arrow-repeat',
                'KRS Anda ditolak. Perbaiki sesuai catatan Dosen Wali' . ($batas ? ' sebelum ' . $this->tgl($batas) : '') . '.',
                route('krs.index'), 'Revisi KRS');
        } elseif ($keadaan['buka'] && $status === KrsPersetujuan::BELUM && !$tertahan) {
            $sisa = $selesai ? $hari->diffInDays($selesai) : null;
            $butir[] = $this->butir('krs-belum', $sisa !== null && $sisa <= 3 ? 'perhatian' : 'info', 'bi-card-checklist',
                'Anda belum mengajukan KRS ' . $ta->nama_semester . '.' . ($selesai ? ' Pengisian ditutup ' . $this->tgl($selesai) . ($sisa === 0 ? ' (hari ini)' : ($sisa <= 3 ? " ({$sisa} hari lagi)" : '')) . '.' : ''),
                route('krs.index'), 'Isi KRS');
        } elseif ($krsSegera && $status === KrsPersetujuan::BELUM && !$tertahan) {
            $butir[] = $this->butir('krs-segera', 'info', 'bi-calendar-event',
                'Pengisian KRS ' . $ta->nama_semester . ' dibuka ' . $this->tgl($mulai) . '.', route('kalender.halaman'), 'Kalender');
        }

        return $butir;
    }

    // ------------------------------------------------------------------ dosen & kaprodi

    private function dosen(User $user, ?TahunAkademik $ta): array
    {
        if (!$ta) {
            return [];
        }
        $dosen = $user->dosen;
        $butir = [];
        $masa = KalenderPengendali::masaValidasi($ta);
        $batas = $masa ? ' Batas validasi ' . $this->tgl($masa['batas']) . '.' : '';
        $dekat = $masa && now()->startOfDay()->diffInDays($masa['batas'], false) <= 2;
        $bisaValidasi = !KalenderPengendali::alasanDiluarPeriode('validasi_krs', $ta);

        $menunggu = fn ($q) => KrsPersetujuan::where('tahun_akademik_id', $ta->id)->where('status', KrsPersetujuan::MENUNGGU)
            ->whereHas('mahasiswa', $q)->count();

        if ($bisaValidasi) {
            $wali = $menunggu(fn ($m) => $m->where('dosen_wali_id', $dosen->id));
            if ($wali > 0) {
                $butir[] = $this->butir('krs-wali', $dekat ? 'perhatian' : 'info', 'bi-person-check',
                    "{$wali} KRS mahasiswa perwalian menunggu persetujuan Anda.{$batas}", route('perwalian.index'), 'Periksa');
            }

            $prodiIds = ProgramStudi::where('kaprodi_dosen_id', $dosen->id)->pluck('id');
            if ($prodiIds->isNotEmpty()) {
                $prodi = $menunggu(fn ($m) => $m->whereIn('program_studi_id', $prodiIds)
                    ->where(fn ($w) => $w->whereNull('dosen_wali_id')->orWhere('dosen_wali_id', '!=', $dosen->id)));
                if ($prodi > 0) {
                    $butir[] = $this->butir('krs-prodi', $dekat ? 'perhatian' : 'info', 'bi-list-check',
                        "{$prodi} KRS di program studi Anda masih menunggu persetujuan.{$batas}", route('kaprodi.dashboard'), 'Lihat');
                }
                $tanpaWali = Mahasiswa::whereIn('program_studi_id', $prodiIds)->where('status_mahasiswa', 'Aktif')->whereNull('dosen_wali_id')->count();
                if ($tanpaWali > 0) {
                    $butir[] = $this->butir('tanpa-wali', 'info', 'bi-people',
                        "{$tanpaWali} mahasiswa aktif belum punya Dosen Wali.", route('perwalian.index'), 'Tetapkan');
                }
            }
        }

        $nilai = KalenderPengendali::acara('input_nilai', $ta->id);
        if ($nilai && KalenderPengendali::status($nilai) === 'berlangsung') {
            $sisa = now()->startOfDay()->diffInDays(Carbon::parse($nilai->tanggal_selesai)->startOfDay());
            if ($sisa <= 3) {
                $butir[] = $this->butir('input-nilai', 'perhatian', 'bi-pencil-square',
                    'Periode input nilai ditutup ' . $this->tgl($nilai->tanggal_selesai) . ($sisa === 0 ? ' (hari ini)' : " ({$sisa} hari lagi)") . '.',
                    route('dashboard'), 'Input nilai');
            }
        }

        return $butir;
    }

    // ------------------------------------------------------------------ keuangan & admin

    private function keuangan(): array
    {
        $n = Pembayaran::where('status', 'menunggu_konfirmasi')->count();
        return $n > 0 ? [$this->butir('verifikasi-bayar', 'info', 'bi-receipt',
            "{$n} bukti pembayaran menunggu verifikasi. Mahasiswa belum bisa mengisi KRS sebelum diverifikasi.",
            route('pembayaran.index', ['status' => 'menunggu_konfirmasi']), 'Verifikasi')] : [];
    }

    private function admin(?TahunAkademik $ta): array
    {
        $butir = [];
        if (strtolower((string) Pengaturan::get('status_krs', 'buka')) === 'tutup') {
            $butir[] = $this->butir('saklar-krs', 'perhatian', 'bi-toggle-off',
                'Saklar Darurat KRS sedang TUTUP: semua perubahan KRS terkunci. Kembalikan ke Normal bila keadaan sudah pulih.',
                route('admin.pengaturan.index'), 'Pengaturan');
        }

        $masa = $ta ? KalenderPengendali::masaValidasi($ta) : null;
        if ($masa && now()->startOfDay()->gt($masa['batas'])) {
            $n = KrsPersetujuan::where('tahun_akademik_id', $ta->id)->where('status', KrsPersetujuan::MENUNGGU)->count();
            if ($n > 0) {
                $butir[] = $this->butir('krs-lewat-batas', 'perhatian', 'bi-hourglass-bottom',
                    "{$n} KRS masih menunggu persetujuan padahal batas validasi sudah lewat ({$this->tgl($masa['batas'])}). Perpanjang batasnya bila perlu.",
                    route('admin.kalender.edit', $masa['acara']), 'Atur batas');
            }
        }
        return $butir;
    }

    // ------------------------------------------------------------------ bantu

    private function butir(string $kunci, string $tingkat, string $ikon, string $teks, ?string $tautan = null, ?string $aksi = null): array
    {
        return compact('kunci', 'tingkat', 'ikon', 'teks', 'tautan', 'aksi');
    }

    private function tgl($t): string
    {
        return Carbon::parse($t)->translatedFormat('d M Y');
    }
}
