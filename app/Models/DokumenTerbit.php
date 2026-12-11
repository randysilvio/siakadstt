<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DokumenTerbit extends Model
{
    protected $table = 'dokumen_terbits';

    protected $fillable = ['kode', 'jenis', 'mahasiswa_id', 'ringkasan', 'sidik', 'diterbitkan_oleh'];

    protected $casts = [
        'ringkasan' => 'array',
    ];

    public const JUDUL = [
        'KRS'        => 'KARTU RENCANA STUDI (KRS) AKADEMIK',
        'KHS'        => 'KARTU HASIL STUDI (KHS) SEMESTER',
        'TRANSKRIP'  => 'TRANSKRIP NILAI AKADEMIK RESMI',
        'SURATAKTIF' => 'SURAT KETERANGAN AKTIF KULIAH',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function penerbit()
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }

    /**
     * Mencatat dokumen yang dicetak beserta ringkasan isinya dan mengembalikan record dengan kode verifikasi baru.
     * Cetakan berulang dengan isi identik memakai kode yang sama agar tidak menumpuk.
     */
    public static function terbitkan(string $jenis, Mahasiswa $mahasiswa, array $ringkasan): self
    {
        $sidik = hash('sha256', json_encode($ringkasan, JSON_UNESCAPED_UNICODE));

        $ada = static::where('jenis', $jenis)
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('sidik', $sidik)
            ->first();
        if ($ada) {
            return $ada;
        }

        do {
            $kode = $jenis . '-' . strtoupper(Str::random(12));
        } while (static::where('kode', $kode)->exists());

        return static::create([
            'kode'             => $kode,
            'jenis'            => $jenis,
            'mahasiswa_id'     => $mahasiswa->id,
            'ringkasan'        => $ringkasan,
            'sidik'            => $sidik,
            'diterbitkan_oleh' => Auth::id(),
        ]);
    }

    /** Nomor indeks surat aktif dibandingkan sebagai angka bila berupa angka ("015" = "15"). */
    public static function normalNomor(?string $nomor): string
    {
        $nomor = strtoupper(trim((string) $nomor));
        return ctype_digit($nomor) ? (ltrim($nomor, '0') ?: '0') : $nomor;
    }

    /** Surat aktif kuliah yang terbit pada satu tahun kalender (penomoran direset per tahun). */
    public static function suratAktifTahun(int $tahun)
    {
        return static::where('jenis', 'SURATAKTIF')->whereYear('created_at', $tahun)->get(['id', 'mahasiswa_id', 'ringkasan', 'created_at']);
    }

    /** Usulan nomor indeks berikutnya: nomor angka terbesar tahun ini + 1, tiga digit. */
    public static function nomorSuratAktifBerikutnya(?int $tahun = null): string
    {
        $maks = static::suratAktifTahun($tahun ?? (int) now()->format('Y'))
            ->map(fn ($d) => trim((string) ($d->ringkasan['nomor_surat'] ?? '')))
            ->filter(fn ($n) => ctype_digit($n))
            ->map(fn ($n) => (int) $n)
            ->max() ?? 0;

        return str_pad((string) ($maks + 1), 3, '0', STR_PAD_LEFT);
    }

    /** Surat aktif lain (milik mahasiswa berbeda) yang sudah memakai nomor ini pada tahun yang sama. */
    public static function pemakaiNomorSuratAktif(string $nomor, int $mahasiswaId, ?int $tahun = null): ?self
    {
        $cari = static::normalNomor($nomor);

        return static::suratAktifTahun($tahun ?? (int) now()->format('Y'))
            ->first(fn ($d) => $d->mahasiswa_id !== $mahasiswaId && static::normalNomor($d->ringkasan['nomor_surat'] ?? '') === $cari);
    }

    /** Memastikan ringkasan yang tersimpan belum diubah sejak diterbitkan. */
    public function utuh(): bool
    {
        return hash_equals($this->sidik, hash('sha256', json_encode($this->ringkasan, JSON_UNESCAPED_UNICODE)));
    }
}
