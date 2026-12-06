<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Mengurai teks waktu ala kalender akademik Indonesia menjadi rentang tanggal.
 *
 * Contoh yang didukung:
 *   "11–15 Januari 2027", "5 & 6 Februari 2027", "10 – 11 Maret 2027", "17 Mei 2027",
 *   "19 Juni–25 Juli 2027", "3 Desember 2026–12 Juni 2027 (Gel I)",
 *   "15–17 Juni 2027 (Gel I)\n13–15 Juli 2027 (Gel II)", "2027-01-11", "11/01/2027 s/d 15/01/2027".
 *
 * Satu teks bisa berisi beberapa segmen (dipisah baris baru / titik koma / label dalam kurung).
 */
class TanggalIndonesia
{
    private const BULAN = [
        'jan' => 1, 'feb' => 2, 'peb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
        'agu' => 8, 'agt' => 8, 'ags' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'nop' => 11,
        'des' => 12, 'dec' => 12,
    ];

    /**
     * @return array{segmen: array<int, array{mulai: Carbon, selesai: Carbon, label: ?string}>, galat: ?string, catatan: array<int,string>}
     */
    public static function urai(?string $teks, ?int $tahunBawaan = null): array
    {
        $teks = trim((string) $teks);
        if ($teks === '') {
            return ['segmen' => [], 'galat' => 'Waktu kosong.', 'catatan' => []];
        }

        $segmen = [];
        $catatan = [];
        foreach (self::potongSegmen($teks) as [$isi, $label]) {
            $hasil = self::uraiSegmen($isi, $tahunBawaan);
            if (is_string($hasil)) {
                return ['segmen' => [], 'galat' => $hasil . ' ("' . $isi . '")', 'catatan' => []];
            }
            [$mulai, $selesai, $cat] = $hasil;
            $catatan = array_merge($catatan, $cat);
            $segmen[] = ['mulai' => $mulai, 'selesai' => $selesai, 'label' => $label];
        }

        return ['segmen' => $segmen, 'galat' => $segmen ? null : 'Tanggal tidak dikenali.', 'catatan' => array_values(array_unique($catatan))];
    }

    /** Pecah teks menjadi [isi, label] per segmen. Label diambil dari kurung, mis. "(Gel I)". */
    private static function potongSegmen(string $teks): array
    {
        // "… (Gel I) 16 Juni …" → beri pemisah setelah label kurung yang diikuti tanggal lain
        $teks = preg_replace('/\)\s*(?=\d)/u', ")\n", $teks);
        $hasil = [];
        foreach (preg_split('/[\r\n;]+/u', $teks) as $bagian) {
            $bagian = trim($bagian);
            if ($bagian === '') {
                continue;
            }
            $label = null;
            if (preg_match('/\(([^)]*)\)/u', $bagian, $m)) {
                $label = self::rapikanLabel($m[1]);
                $bagian = trim(preg_replace('/\([^)]*\)/u', ' ', $bagian));
            }
            if ($bagian !== '') {
                $hasil[] = [$bagian, $label];
            }
        }
        return $hasil;
    }

    private static function rapikanLabel(string $label): ?string
    {
        $label = trim(preg_replace('/\s+/u', ' ', $label));
        if ($label === '') {
            return null;
        }
        // "gel i" / "gelombang 2" → "Gel I" / "Gel II"
        if (preg_match('/^gel(?:ombang)?\.?\s*([ivx]+|\d+)$/iu', $label, $m)) {
            return 'Gel ' . self::romawi(self::angkaGelombang($m[1]));
        }
        return $label;
    }

    public static function angkaGelombang(string $nilai): int
    {
        $nilai = strtolower(trim($nilai));
        if (ctype_digit($nilai)) {
            return (int) $nilai;
        }
        $peta = ['i' => 1, 'v' => 5, 'x' => 10];
        $total = 0;
        $sebelum = 0;
        foreach (array_reverse(str_split($nilai)) as $huruf) {
            $n = $peta[$huruf] ?? 0;
            $total += $n < $sebelum ? -$n : $n;
            $sebelum = max($sebelum, $n);
        }
        return $total;
    }

    public static function romawi(int $n): string
    {
        $peta = [10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I'];
        $hasil = '';
        foreach ($peta as $nilai => $huruf) {
            while ($n >= $nilai) {
                $hasil .= $huruf;
                $n -= $nilai;
            }
        }
        return $hasil;
    }

    /** @return array{0: Carbon, 1: Carbon, 2: array<int,string>}|string */
    private static function uraiSegmen(string $isi, ?int $tahunBawaan)
    {
        $s = mb_strtolower($isi);
        $catatan = [];

        // tanggal angka → bentuk "d bulan yyyy"
        $s = preg_replace_callback('/\b(\d{4})-(\d{1,2})-(\d{1,2})\b/u', fn ($m) => (int) $m[3] . ' ' . $m[2] . '# ' . $m[1], $s);
        $s = preg_replace_callback('/\b(\d{1,2})[\/.](\d{1,2})[\/.](\d{4})\b/u', fn ($m) => (int) $m[1] . ' ' . (int) $m[2] . '# ' . $m[3], $s);

        // penghubung rentang
        $s = preg_replace('/[\x{2010}-\x{2015}\x{2212}]/u', '-', $s);
        $s = preg_replace('/\b(s\.?\s*\/?\s*d\.?|sampai(?:\s+dengan)?|hingga|sd)\b/u', '-', $s);
        // "5 & 6", "5 dan 6", "5, 6" → rentang
        $s = preg_replace('/(\d)\s*(?:&|dan|,)\s*(?=\d)/u', '$1-', $s);
        $s = trim(preg_replace('/\s+/u', ' ', str_replace(['–', '—'], '-', $s)));

        $bagian = array_values(array_filter(array_map('trim', explode('-', $s)), fn ($b) => $b !== ''));
        if (count($bagian) > 2) {
            $catatan[] = 'Lebih dari dua tanggal; dipakai tanggal pertama sampai terakhir.';
            $bagian = [$bagian[0], end($bagian)];
        }
        if (!$bagian) {
            return 'Tanggal tidak dikenali';
        }

        $akhir = self::uraiTitik(end($bagian));
        $awal = count($bagian) === 2 ? self::uraiTitik($bagian[0]) : $akhir;
        if (!$akhir || !$awal) {
            return 'Tanggal tidak dikenali';
        }

        // lengkapi bulan/tahun sisi kiri dari sisi kanan, tahun dari bawaan
        $awal['bulan'] ??= $akhir['bulan'];
        $akhir['bulan'] ??= $awal['bulan'];
        $akhir['tahun'] ??= $awal['tahun'] ?? $tahunBawaan;
        $awal['tahun'] ??= $akhir['tahun'];
        if (!$awal['bulan'] || !$akhir['bulan']) {
            return 'Bulan tidak ditemukan';
        }
        if (!$awal['tahun'] || !$akhir['tahun']) {
            return 'Tahun tidak ditemukan';
        }
        if (!preg_match('/\d{4}/', $s) && $tahunBawaan) {
            $catatan[] = 'Tahun tidak tertulis; dianggap ' . $tahunBawaan . '.';
        }

        foreach ([$awal, $akhir] as $t) {
            if (!checkdate($t['bulan'], $t['hari'], $t['tahun'])) {
                return 'Tanggal tidak ada di kalender';
            }
        }
        $mulai = Carbon::create($awal['tahun'], $awal['bulan'], $awal['hari'])->startOfDay();
        $selesai = Carbon::create($akhir['tahun'], $akhir['bulan'], $akhir['hari'])->startOfDay();

        // "28 Desember – 3 Januari 2027": tahun kiri ikut kanan → mundurkan satu tahun
        if ($mulai->gt($selesai) && $awal['tahun'] === $akhir['tahun'] && empty($awal['tahunTertulis']) && $awal['bulan'] > $akhir['bulan']) {
            $mulai->subYear();
        }
        if ($mulai->gt($selesai)) {
            return 'Tanggal mulai setelah tanggal selesai';
        }
        if ($mulai->diffInDays($selesai) > 400) {
            $catatan[] = 'Rentang lebih dari setahun; periksa kembali tahunnya.';
        }

        return [$mulai, $selesai, $catatan];
    }

    /** "11", "11 januari", "11 januari 2027", "11 1# 2027" (bulan angka). */
    private static function uraiTitik(string $t): ?array
    {
        if (!preg_match('/^(\d{1,2})(?:\s+([a-z]+\.?|\d{1,2}#))?(?:\s+(\d{4}))?$/u', trim($t), $m)) {
            return null;
        }
        $bulan = null;
        if (!empty($m[2])) {
            if (str_ends_with($m[2], '#')) {
                $bulan = (int) rtrim($m[2], '#');
            } else {
                $bulan = self::BULAN[substr(rtrim($m[2], '.'), 0, 3)] ?? null;
                if (!$bulan) {
                    return null;
                }
            }
        }
        return [
            'hari' => (int) $m[1],
            'bulan' => $bulan,
            'tahun' => !empty($m[3]) ? (int) $m[3] : null,
            'tahunTertulis' => !empty($m[3]),
        ];
    }
}
