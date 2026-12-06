<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\APITimeoutException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\BadRequestException;
use Anthropic\Core\Exceptions\PaymentRequiredException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Membaca tabel kalender akademik dari gambar poster dengan Claude (Anthropic API).
 * Hasilnya hanya USULAN: selalu lewat pratinjau KalenderImpor, tidak ada yang tersimpan otomatis.
 * Butuh ANTHROPIC_API_KEY di .env. Gambar tidak disimpan di server.
 */
class KalenderPembacaPoster
{
    private const SISI_MAKS = 1568; // sisi lebih panjang dari ini diperkecil oleh API; kecilkan sendiri agar unggahan ringan

    public static function aktif(): bool
    {
        return (string) config('services.anthropic.key') !== '';
    }

    /**
     * @return array{baris: array, judul_dokumen: ?string, gambar: string} gambar = data URL JPEG untuk ditampilkan di pratinjau
     * @throws RuntimeException pesan siap tampil
     */
    public static function baca(UploadedFile $berkas): array
    {
        if (!self::aktif()) {
            throw new RuntimeException('Fitur baca poster belum aktif: ANTHROPIC_API_KEY belum diisi di .env.');
        }
        $jpeg = self::siapkanGambar($berkas);

        $client = new Client(
            apiKey: (string) config('services.anthropic.key'),
            requestOptions: ['transporter' => new GuzzleClient(['timeout' => 180]), 'maxRetries' => 2],
        );

        try {
            $pesan = $client->beta->messages->create(
                maxTokens: 16000,
                model: (string) config('services.anthropic.model'),
                system: self::INSTRUKSI,
                messages: [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => 'image/jpeg', 'data' => base64_encode($jpeg)]],
                        ['type' => 'text', 'text' => 'Salin tabel kalender akademik pada gambar ini.'],
                    ],
                ]],
                outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => self::SKEMA]],
                // bila model utama menolak karena kebijakan, API otomatis mencoba model cadangan bawaan
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException|PermissionDeniedException) {
            throw new RuntimeException('API key Anthropic tidak valid atau tidak punya akses. Periksa ANTHROPIC_API_KEY di .env.');
        } catch (PaymentRequiredException) {
            throw new RuntimeException('Saldo/kredit akun Anthropic habis. Isi ulang di console.anthropic.com, atau gunakan impor Excel.');
        } catch (RateLimitException) {
            throw new RuntimeException('Terlalu banyak permintaan ke layanan AI. Tunggu sebentar lalu coba lagi.');
        } catch (BadRequestException $e) {
            throw new RuntimeException('Gambar ditolak layanan AI (' . $e->getMessage() . '). Coba gambar lain atau gunakan impor Excel.');
        } catch (APIStatusException $e) {
            throw new RuntimeException('Layanan AI sedang bermasalah (' . ($e->getType() ?? 'galat ' . $e->status) . '). Coba lagi beberapa saat, atau gunakan impor Excel.');
        } catch (APITimeoutException) {
            throw new RuntimeException('Layanan AI terlalu lama merespons. Coba lagi.');
        } catch (APIConnectionException) {
            throw new RuntimeException('Server tidak bisa terhubung ke layanan AI. Periksa koneksi internet server/hosting.');
        }

        if ($pesan->stopReason === 'refusal') {
            throw new RuntimeException('Layanan AI menolak membaca gambar ini. Gunakan impor Excel atau tempel tabel.');
        }
        if ($pesan->stopReason === 'max_tokens') {
            throw new RuntimeException('Tabel terlalu panjang untuk dibaca sekaligus. Potong poster menjadi dua bagian, atau gunakan impor Excel.');
        }

        $json = null;
        foreach ($pesan->content as $blok) {
            if ($blok->type === 'text') {
                $json = json_decode($blok->text, true);
                break;
            }
        }
        if (!is_array($json) || !isset($json['baris'])) {
            throw new RuntimeException('Hasil bacaan AI tidak bisa diproses. Coba lagi, atau gunakan impor Excel.');
        }
        if (empty($json['tabel_ditemukan']) || !$json['baris']) {
            throw new RuntimeException('Tidak ditemukan tabel kalender akademik pada gambar ini.');
        }

        $baris = array_map(fn ($b) => [
            'no' => trim((string) ($b['no'] ?? '')),
            'kegiatan' => trim((string) ($b['kegiatan'] ?? '')),
            'rincian' => array_values(array_filter(array_map('trim', (array) ($b['rincian'] ?? [])))),
            'waktu' => trim((string) ($b['waktu'] ?? '')),
            'ket' => trim((string) ($b['keterangan'] ?? '')),
            'jenis' => '',
        ], array_slice($json['baris'], 0, KalenderImpor::MAKS_BARIS));

        return [
            'baris' => array_values(array_filter($baris, fn ($b) => $b['kegiatan'] !== '' || $b['waktu'] !== '')),
            'judul_dokumen' => trim((string) ($json['judul_dokumen'] ?? '')) ?: null,
            'gambar' => 'data:image/jpeg;base64,' . base64_encode($jpeg),
        ];
    }

    /** Perkecil & ubah ke JPEG (juga membuang metadata EXIF/GPS). */
    private static function siapkanGambar(UploadedFile $berkas): string
    {
        $isi = file_get_contents($berkas->getRealPath());
        $gambar = $isi !== false ? @imagecreatefromstring($isi) : false;
        if (!$gambar) {
            throw new RuntimeException('Berkas bukan gambar yang bisa dibaca (gunakan JPG atau PNG).');
        }
        $l = imagesx($gambar);
        $t = imagesy($gambar);
        $skala = min(1, self::SISI_MAKS / max($l, $t));
        $kanvas = imagecreatetruecolor(max(1, (int) round($l * $skala)), max(1, (int) round($t * $skala)));
        imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255)); // PNG transparan → latar putih
        imagecopyresampled($kanvas, $gambar, 0, 0, 0, 0, imagesx($kanvas), imagesy($kanvas), $l, $t);
        ob_start();
        imagejpeg($kanvas, null, 90);
        $jpeg = (string) ob_get_clean();
        imagedestroy($gambar);
        imagedestroy($kanvas);
        return $jpeg;
    }

    private const INSTRUKSI = <<<'TEKS'
Anda menyalin tabel dari gambar kalender akademik perguruan tinggi di Indonesia. Hasil salinan akan diperiksa admin
baris demi baris sebelum disimpan, lalu tanggalnya diurai oleh program. Karena itu salin apa adanya, jangan menafsirkan.

- Salin setiap baris tabel kegiatan, berurutan dari atas ke bawah. Jangan melewatkan, menggabungkan, atau menambah baris.
- "kegiatan": baris judul kegiatan, persis seperti tertulis (tanpa nomor urut dan tanpa titik dua di akhir).
- "rincian": butir-butir di bawah judul (biasanya bertanda •), satu butir per elemen, tanpa tanda butirnya. Kosongkan bila tidak ada.
- "waktu": teks kolom waktu/tanggal persis seperti tertulis, termasuk label dalam kurung seperti "(Gel I)".
  Bila sel berisi beberapa baris, gabungkan dengan karakter baris baru (\n). Jangan memperbaiki tahun atau tanggal
  yang tampak salah ketik; program akan menandainya untuk diperiksa admin.
- "keterangan": isi kolom keterangan/status (mis. "Siap", "Libur"). Kosongkan bila tidak ada.
- "no": nomor urut baris bila ada.
- "judul_dokumen": judul utama dokumen yang menyebut semester dan tahun akademik, mis. "Kalender Akademik Semester Genap TA. 2026/2027".
- Abaikan kop surat, catatan kaki, tanda tangan, dan slogan.
- Bila gambar tidak berisi tabel kalender akademik, isi "tabel_ditemukan" dengan false dan "baris" dengan daftar kosong.
TEKS;

    private const SKEMA = [
        'type' => 'object',
        'properties' => [
            'tabel_ditemukan' => ['type' => 'boolean'],
            'judul_dokumen' => ['type' => 'string'],
            'baris' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'no' => ['type' => 'string'],
                        'kegiatan' => ['type' => 'string'],
                        'rincian' => ['type' => 'array', 'items' => ['type' => 'string']],
                        'waktu' => ['type' => 'string'],
                        'keterangan' => ['type' => 'string'],
                    ],
                    'required' => ['no', 'kegiatan', 'rincian', 'waktu', 'keterangan'],
                    'additionalProperties' => false,
                ],
            ],
        ],
        'required' => ['tabel_ditemukan', 'judul_dokumen', 'baris'],
        'additionalProperties' => false,
    ];
}
