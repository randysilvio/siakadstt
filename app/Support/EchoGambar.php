<?php

namespace App\Support;

use App\Models\EchoCampaign;
use App\Models\EchoHasil;
use App\Models\Pengaturan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pengolahan gambar Echo (twibbon):
 * - Bingkai PNG dari admin diperiksa (rasio & transparansi) lalu dinormalkan ke ukuran kanvas campaign.
 * - Foto hasil pengunjung dikodekan ulang (JPEG bersih tanpa metadata) dan dibuatkan kartu pratinjau
 *   1200×630 untuk WhatsApp/Facebook/X/Telegram: foto hasil di atas latar blur bernuansa warna kampus.
 */
class EchoGambar
{
    private const MAP_BINGKAI = 'echo/bingkai';
    private const MAP_HASIL = 'echo/hasil';
    private const MAP_OG = 'echo/og';
    private const MAKS_SISI = 5000;

    // ------------------------------------------------------------------ bingkai (admin)

    /** Pesan galat bila bingkai tidak layak, null bila layak. */
    public static function periksaBingkai(UploadedFile $berkas, string $rasio): ?string
    {
        $info = @getimagesize($berkas->getRealPath());
        if (!$info || ($info[2] ?? null) !== IMAGETYPE_PNG) {
            return 'Bingkai harus berupa berkas PNG.';
        }
        [$w, $h] = $info;
        if ($w > self::MAKS_SISI || $h > self::MAKS_SISI) {
            return "Ukuran bingkai terlalu besar ({$w}×{$h}). Maksimal " . self::MAKS_SISI . ' piksel per sisi.';
        }
        $target = EchoCampaign::UKURAN[$rasio] ?? null;
        if (!$target) {
            return 'Ukuran bingkai tidak dikenal.';
        }
        if ($w < 600) {
            return "Resolusi bingkai terlalu kecil ({$w}×{$h}). Disarankan {$target['lebar']}×{$target['tinggi']} piksel.";
        }
        if (abs(($w / $h) - ($target['lebar'] / $target['tinggi'])) > 0.012) {
            $cocok = self::tebakRasio($w, $h);
            return "Bingkai berukuran {$w}×{$h} tidak sesuai rasio {$rasio}"
                . ($cocok ? " — sepertinya bingkai ini rasio {$cocok}, ganti pilihan ukurannya." : " (disarankan {$target['lebar']}×{$target['tinggi']} piksel).");
        }
        if (!self::punyaTransparansi($berkas->getRealPath())) {
            return 'PNG ini tidak memiliki area transparan, sehingga foto pengguna akan tertutup penuh. Ekspor ulang bingkai dengan latar transparan.';
        }
        return null;
    }

    public static function tebakRasio(int $w, int $h): ?string
    {
        foreach (EchoCampaign::UKURAN as $r => $u) {
            if (abs(($w / $h) - ($u['lebar'] / $u['tinggi'])) <= 0.012) {
                return $r;
            }
        }
        return null;
    }

    /** Simpan bingkai pada ukuran kanvas campaign (PNG dengan alfa). Mengembalikan jalur di disk public. */
    public static function simpanBingkai(UploadedFile $berkas, string $rasio, string $slug): string
    {
        @ini_set('memory_limit', '512M');
        $u = EchoCampaign::UKURAN[$rasio];
        $src = imagecreatefrompng($berkas->getRealPath());
        if (!$src) {
            throw new \RuntimeException('Bingkai PNG tidak dapat dibaca.');
        }
        imagepalettetotruecolor($src);
        $dst = imagecreatetruecolor($u['lebar'], $u['tinggi']);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $u['lebar'], $u['tinggi'], imagesx($src), imagesy($src));
        imagedestroy($src);

        ob_start();
        imagepng($dst, null, 7);
        $isi = ob_get_clean();
        imagedestroy($dst);

        $jalur = self::MAP_BINGKAI . '/' . Str::limit($slug, 60, '') . '-' . Str::lower(Str::random(6)) . '.png';
        Storage::disk('public')->put($jalur, $isi);
        return $jalur;
    }

    /** PNG bertipe warna RGBA / abu-abu+alfa, atau palet dengan chunk tRNS. */
    private static function punyaTransparansi(string $berkas): bool
    {
        $kepala = (string) file_get_contents($berkas, false, null, 0, 64 * 1024);
        $tipeWarna = strlen($kepala) > 25 ? ord($kepala[25]) : 0;
        return in_array($tipeWarna, [4, 6], true) || str_contains($kepala, 'tRNS');
    }

    // ------------------------------------------------------------------ hasil (pengunjung)

    public static function simpanHasil(UploadedFile $berkas, EchoCampaign $campaign): EchoHasil
    {
        @ini_set('memory_limit', '512M');
        $info = @getimagesize($berkas->getRealPath());
        if (!$info || !in_array($info[2] ?? null, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new \InvalidArgumentException('Berkas foto tidak dikenali.');
        }
        if ($info[0] !== $campaign->lebar() || $info[1] !== $campaign->tinggi()) {
            throw new \InvalidArgumentException('Ukuran foto hasil tidak sesuai bingkai.');
        }
        $g = @imagecreatefromstring((string) file_get_contents($berkas->getRealPath()));
        if (!$g) {
            throw new \InvalidArgumentException('Berkas foto rusak.');
        }

        do {
            $kode = Str::random(12);
        } while (EchoHasil::where('kode', $kode)->exists());

        $disk = Storage::disk('public');
        $jalur = self::MAP_HASIL . "/{$kode}.jpg";
        // dikodekan ulang: hanya piksel yang disimpan (metadata/EXIF lokasi ikut terbuang)
        $latar = imagecreatetruecolor(imagesx($g), imagesy($g));
        imagefill($latar, 0, 0, imagecolorallocate($latar, 255, 255, 255));
        imagecopy($latar, $g, 0, 0, 0, 0, imagesx($g), imagesy($g));
        imageinterlace($latar, true);
        ob_start();
        imagejpeg($latar, null, 90);
        $disk->put($jalur, ob_get_clean());

        $og = null;
        try {
            $kartu = self::kartu($latar, $campaign->judul, 'Buat versi kamu di ' . GambarBagikan::domain() . '/echo');
            $og = self::MAP_HASIL . "/{$kode}-og.jpg";
            $disk->put($og, GambarBagikan::jpeg($kartu));
            imagedestroy($kartu);
        } catch (\Throwable $e) {
            Log::warning('Kartu pratinjau Echo gagal dibuat: ' . $e->getMessage());
            $og = null;
        }
        imagedestroy($g);
        imagedestroy($latar);

        return EchoHasil::create([
            'echo_campaign_id' => $campaign->id,
            'kode' => $kode,
            'gambar' => $jalur,
            'gambar_og' => $og,
            'kedaluwarsa_at' => now()->addHours(EchoHasil::MASA_BERLAKU_JAM),
        ]);
    }

    /** @return array{url:string, lebar:?int, tinggi:?int} */
    public static function ogHasil(EchoHasil $h): array
    {
        if ($h->gambar_og && Storage::disk('public')->exists($h->gambar_og)) {
            return ['url' => GambarBagikan::absolut(asset('storage/' . $h->gambar_og)), 'lebar' => 1200, 'tinggi' => 630];
        }
        return ['url' => GambarBagikan::absolut(asset('storage/' . $h->gambar)), 'lebar' => null, 'tinggi' => null];
    }

    // ------------------------------------------------------------------ pratinjau campaign

    /** Kartu pratinjau campaign: bingkai di atas siluet "fotomu di sini". */
    public static function ogCampaign(EchoCampaign $c): array
    {
        $disk = Storage::disk('public');
        $sidik = substr(md5(implode('|', [$c->bingkai, $c->judul, optional($c->updated_at)->timestamp, GambarBagikan::sidikMerek()])), 0, 10);
        $jalur = self::MAP_OG . "/campaign-{$c->id}-{$sidik}.jpg";
        try {
            if (!$disk->exists($jalur)) {
                $contoh = self::contohDenganBingkai($c);
                if (!$contoh) {
                    throw new \RuntimeException('Bingkai tidak terbaca.');
                }
                $kartu = self::kartu($contoh, $c->judul, 'Pasang bingkaimu di ' . GambarBagikan::domain() . '/echo');
                imagedestroy($contoh);
                self::hapusOgCampaign($c->id);
                $disk->put($jalur, GambarBagikan::jpeg($kartu));
                imagedestroy($kartu);
            }
            return ['url' => GambarBagikan::absolut(asset('storage/' . $jalur)), 'lebar' => 1200, 'tinggi' => 630];
        } catch (\Throwable $e) {
            Log::warning('Kartu pratinjau campaign Echo gagal: ' . $e->getMessage());
            return GambarBagikan::situs($c->judul);
        }
    }

    public static function hapusOgCampaign(int $id): void
    {
        $disk = Storage::disk('public');
        foreach ($disk->files(self::MAP_OG) as $f) {
            if (str_starts_with(basename($f), "campaign-{$id}-")) {
                $disk->delete($f);
            }
        }
    }

    private static function contohDenganBingkai(EchoCampaign $c)
    {
        $berkas = Storage::disk('public')->path($c->bingkai);
        $bingkai = is_file($berkas) ? @imagecreatefrompng($berkas) : null;
        if (!$bingkai) {
            return null;
        }
        $W = 540;
        $H = (int) round($W * $c->tinggi() / $c->lebar());
        $g = imagecreatetruecolor($W, $H);
        // latar "foto" netral bergradasi + siluet orang
        for ($y = 0; $y < $H; $y++) {
            $t = $y / max(1, $H - 1);
            $v = (int) round(226 - 30 * $t);
            imageline($g, 0, $y, $W, $y, imagecolorallocate($g, $v, $v + 3, $v + 8));
        }
        $siluet = imagecolorallocate($g, 148, 163, 184);
        $cx = (int) ($W / 2);
        $kepala = (int) ($W * 0.26);
        $cy = (int) ($H * 0.42);
        imagefilledellipse($g, $cx, $cy, $kepala, $kepala, $siluet);
        imagefilledellipse($g, $cx, $cy + (int) ($kepala * 1.55), (int) ($W * 0.62), (int) ($kepala * 1.7), $siluet);

        imagealphablending($g, true);
        imagecopyresampled($g, $bingkai, 0, 0, 0, 0, $W, $H, imagesx($bingkai), imagesy($bingkai));
        imagedestroy($bingkai);
        return $g;
    }

    // ------------------------------------------------------------------ kartu 1200×630

    /** Foto (hasil/contoh) berbingkai putih di kiri, latar blur foto + rona warna kampus, teks di kanan. */
    private static function kartu($foto, string $judul, string $ajakan)
    {
        $W = 1200;
        $H = 630;
        $g = imagecreatetruecolor($W, $H);
        imagealphablending($g, true);
        $fw = imagesx($foto);
        $fh = imagesy($foto);

        // 1. latar: foto diperkecil lalu diperbesar (blur murah) + rona warna utama kampus
        $kecilW = 40;
        $kecilH = 21;
        $kecil = imagecreatetruecolor($kecilW, $kecilH);
        $skala = max($kecilW / $fw, $kecilH / $fh);
        $cw = (int) round($kecilW / $skala);
        $ch = (int) round($kecilH / $skala);
        imagecopyresampled($kecil, $foto, 0, 0, (int) (($fw - $cw) / 2), (int) (($fh - $ch) / 2), $kecilW, $kecilH, $cw, $ch);
        for ($i = 0; $i < 3; $i++) {
            imagefilter($kecil, IMG_FILTER_GAUSSIAN_BLUR);
        }
        // diperbesar bertahap + blur di tiap tahap agar tidak tampak kotak-kotak
        $tengah = imagecreatetruecolor(240, 126);
        imagecopyresampled($tengah, $kecil, 0, 0, 0, 0, 240, 126, $kecilW, $kecilH);
        imagedestroy($kecil);
        for ($i = 0; $i < 12; $i++) {
            imagefilter($tengah, IMG_FILTER_GAUSSIAN_BLUR);
        }
        imagecopyresampled($g, $tengah, 0, 0, 0, 0, $W, $H, 240, 126);
        imagedestroy($tengah);
        for ($i = 0; $i < 3; $i++) {
            imagefilter($g, IMG_FILTER_GAUSSIAN_BLUR);
        }

        $tema = Pengaturan::themeColors();
        [$r, $gr, $b] = self::rgb($tema['primary'] ?? '#1e293b');
        imagefilledrectangle($g, 0, 0, $W, $H, imagecolorallocatealpha($g, $r, $gr, $b, 38));
        imagefilledrectangle($g, 0, 0, $W, $H, imagecolorallocatealpha($g, 0, 0, 0, 95));
        $emas = imagecolorallocate($g, 249, 162, 27);
        imagefilledrectangle($g, 0, $H - 8, $W, $H, $emas);

        // 2. foto berbingkai putih + bayangan
        $maksH = 520;
        $maksW = 560;
        $s = min($maksW / $fw, $maksH / $fh);
        $tw = (int) round($fw * $s);
        $th = (int) round($fh * $s);
        $x = 64;
        $y = (int) (($H - 8 - $th) / 2);
        for ($i = 14; $i >= 1; $i -= 2) {
            imagefilledrectangle($g, $x - $i + 6, $y - $i + 12, $x + $tw + $i + 6, $y + $th + $i + 12, imagecolorallocatealpha($g, 0, 0, 0, 118));
        }
        $tepi = 7;
        imagefilledrectangle($g, $x - $tepi, $y - $tepi, $x + $tw + $tepi - 1, $y + $th + $tepi - 1, imagecolorallocate($g, 255, 255, 255));
        imagecopyresampled($g, $foto, $x, $y, 0, 0, $tw, $th, $fw, $fh);

        // 3. teks
        if (function_exists('imagettftext')) {
            $tebal = resource_path('fonts/Poppins-Bold.ttf');
            $sedang = resource_path('fonts/Poppins-Medium.ttf');
            $putih = imagecolorallocate($g, 255, 255, 255);
            $redup = imagecolorallocatealpha($g, 255, 255, 255, 40);
            $tx = $x + $tw + $tepi + 56;
            $lebarTeks = $W - $tx - 64;

            $logo = GambarBagikan::muat(Pengaturan::logoPhysicalPath());
            $atas = 150;
            if ($logo) {
                GambarBagikan::tempel($g, $logo, $tx, 64, 64);
                imagedestroy($logo);
                $atas = 178;
            }
            // merek "echo" + gelombang
            $mx = $logo ? $tx + 80 : $tx;
            foreach ([10, 22, 32, 18] as $i => $t) {
                imagefilledrectangle($g, $mx + $i * 9, 104 - (int) ($t / 2), $mx + $i * 9 + 4, 104 + (int) ($t / 2), $emas);
            }
            imagettftext($g, 26, 0, $mx + 44, 117, $putih, $tebal, 'echo');
            $singkatan = mb_strtoupper((string) Pengaturan::get('singkatan_kampus', 'STT GPI Papua'));
            $kotak = imagettfbbox(26, 0, $tebal, 'echo');
            imagettftext($g, 15, 0, $mx + 44 + ($kotak[2] - $kotak[0]) + 14, 113, $redup, $sedang, '· ' . mb_substr($singkatan, 0, 24));

            [$ukuran, $baris] = GambarBagikan::bungkus($judul, $tebal, $lebarTeks, [40, 34, 30, 26, 22], 4);
            $tinggiBaris = (int) round($ukuran * 1.62);
            $yy = $atas + 30 + (int) round($ukuran * 1.33);
            foreach ($baris as $bt) {
                imagettftext($g, $ukuran, 0, $tx, $yy, $putih, $tebal, $bt);
                $yy += $tinggiBaris;
            }
            [, $barisAjak] = GambarBagikan::bungkus($ajakan, $sedang, $lebarTeks, [17, 15], 2);
            $yy = $H - 70 - (count($barisAjak) - 1) * 30;
            imagefilledrectangle($g, $tx, $yy - 44, $tx + 46, $yy - 40, $emas);
            foreach ($barisAjak as $bt) {
                imagettftext($g, 17, 0, $tx, $yy, $redup, $sedang, $bt);
                $yy += 30;
            }
        }
        return $g;
    }

    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $n = hexdec(str_pad(substr($hex, 0, 6), 6, '0'));
        return [($n >> 16) & 255, ($n >> 8) & 255, $n & 255];
    }
}
