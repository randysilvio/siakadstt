<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Standar daftar data SIAKAD: pencarian cerdas + paginasi seragam.
 *
 * Dipakai lewat macro Eloquent (didaftarkan di AppServiceProvider):
 *   Mahasiswa::query()->cariCerdas($request->input('search'), ['nim', 'nama_lengkap', 'user.email'])->halaman(15);
 *
 * Pencarian cerdas:
 *  - Kata kunci dipecah per kata; SETIAP kata harus cocok di SALAH SATU kolom ("budi 2023" = nama Budi angkatan 2023).
 *  - Frasa dalam tanda kutip dicari utuh ("teologi sistematika").
 *  - Kolom relasi ditulis "relasi.kolom" (boleh bertingkat: "mahasiswa.user.name").
 *  - Karakter % dan _ dari pengguna diperlakukan sebagai huruf biasa, bukan wildcard.
 *
 * Paginasi:
 *  - Jumlah per halaman dipilih pengguna (?per_page=), dibatasi daftar PILIHAN, dan diingat per halaman selama sesi.
 *  - Filter & pencarian ikut terbawa saat berpindah halaman.
 *  - Bila nomor halaman melewati halaman terakhir (mis. setelah data dihapus), otomatis ke halaman terakhir.
 */
class DaftarCerdas
{
    public const PILIHAN_PER_HALAMAN = [10, 15, 25, 50, 100];
    public const MAKS_KATA = 8;

    /** Nilai pencarian dari request: ?search= (standar), ?q= dan ?cari= tetap dikenali. */
    public static function kataKunci(?string $nama = null): string
    {
        $nilai = $nama !== null ? request($nama) : (request('search') ?? request('q') ?? request('cari'));
        return is_string($nilai) ? trim(preg_replace('/\s+/u', ' ', $nilai)) : '';
    }

    /** @return list<string> */
    public static function pecahKata(?string $kata): array
    {
        $kata = trim((string) $kata);
        if ($kata === '') {
            return [];
        }
        preg_match_all('/"([^"]+)"|(\S+)/u', $kata, $cocok, PREG_SET_ORDER);
        $hasil = [];
        foreach ($cocok as $c) {
            $bagian = trim($c[1] !== '' ? $c[1] : ($c[2] ?? ''));
            if ($bagian !== '' && !in_array(mb_strtolower($bagian), array_map('mb_strtolower', $hasil), true)) {
                $hasil[] = $bagian;
            }
        }
        return array_slice($hasil, 0, self::MAKS_KATA);
    }

    /** Escape wildcard LIKE dengan karakter "!" (berlaku sama di MySQL dan SQLite). */
    public static function pola(string $kata): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kata) . '%';
    }

    public static function terapkanCari(Builder $query, ?string $kata, array $kolom): Builder
    {
        $daftarKata = self::pecahKata($kata);
        if ($daftarKata === [] || $kolom === []) {
            return $query;
        }

        foreach ($daftarKata as $satu) {
            $pola = self::pola($satu);
            $query->where(function (Builder $q) use ($kolom, $pola) {
                foreach ($kolom as $k) {
                    $awal = strtok($k, '.');
                    if (str_contains($k, '.') && method_exists($q->getModel(), $awal)) {
                        // "relasi.kolom" (boleh bertingkat) → whereHas
                        $relasi = substr($k, 0, strrpos($k, '.'));
                        $kolomRelasi = substr($k, strrpos($k, '.') + 1);
                        $q->orWhereHas($relasi, fn (Builder $r) => self::like($r, $r->qualifyColumn($kolomRelasi), $pola));
                    } else {
                        // kolom biasa, atau "tabel.kolom" dari join
                        self::like($q, str_contains($k, '.') ? $k : $q->qualifyColumn($k), $pola, 'or');
                    }
                }
            });
        }

        return $query;
    }

    private static function like(Builder $q, string $kolom, string $pola, string $boolean = 'and'): Builder
    {
        $wrapped = $q->getQuery()->getGrammar()->wrap($kolom);
        return $q->whereRaw("{$wrapped} LIKE ? ESCAPE '!'", [$pola], $boolean);
    }

    /** Jumlah per halaman: dari ?per_page= (diingat di sesi per rute), atau bawaan halaman. */
    public static function perHalaman(int $bawaan = 15): int
    {
        $pilihan = self::pilihan($bawaan);
        $kunci = 'per_halaman.' . (request()->route()?->getName() ?? request()->path());
        $diminta = (int) request('per_page');

        if (in_array($diminta, $pilihan, true)) {
            if (request()->hasSession()) {
                request()->session()->put($kunci, $diminta);
            }
            return $diminta;
        }

        $tersimpan = request()->hasSession() ? (int) request()->session()->get($kunci) : 0;
        return in_array($tersimpan, $pilihan, true) ? $tersimpan : $bawaan;
    }

    /** @return list<int> */
    public static function pilihan(int $bawaan = 15): array
    {
        $daftar = array_unique(array_merge(self::PILIHAN_PER_HALAMAN, [$bawaan]));
        sort($daftar);
        return array_values($daftar);
    }

    public static function halaman(Builder $query, int $bawaan = 15, string $namaHalaman = 'page'): LengthAwarePaginator
    {
        $per = self::perHalaman($bawaan);
        $hasil = (clone $query)->paginate($per, ['*'], $namaHalaman)->withQueryString();

        if ($hasil->isEmpty() && $hasil->currentPage() > 1 && $hasil->total() > 0) {
            $hasil = (clone $query)->paginate($per, ['*'], $namaHalaman, $hasil->lastPage())->withQueryString();
        }

        return $hasil;
    }

    /** Navigasi halaman perlu tampil: ada beberapa halaman, atau data cukup banyak untuk mengganti jumlah per halaman. */
    public static function perluNavigasi($paginator): bool
    {
        return $paginator instanceof LengthAwarePaginator
            && ($paginator->hasPages() || $paginator->total() > min(self::pilihan($paginator->perPage())));
    }

    /** Jumlah filter aktif di URL (selain halaman & jumlah per halaman). */
    public static function jumlahFilterAktif(array $abaikan = []): int
    {
        return collect(request()->query())
            ->except(array_merge(['page', 'per_page'], $abaikan))
            ->filter(fn ($v) => is_array($v) ? array_filter($v, fn ($x) => $x !== null && $x !== '') !== [] : ($v !== null && $v !== ''))
            ->count();
    }
}
