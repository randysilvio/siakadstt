<?php

namespace App\Console\Commands;

use App\Models\EchoHasil;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Hapus foto hasil Echo yang lewat masa berlaku (24 jam), beserta berkasnya.
 * Juga menyapu berkas yatim di storage/app/public/echo/hasil (mis. sisa proses yang terputus).
 */
class BersihkanEchoCommand extends Command
{
    protected $signature = 'siakad:bersihkan-echo';
    protected $description = 'Hapus foto hasil Echo (twibbon) yang sudah lewat 24 jam';

    public function handle(): int
    {
        $jumlah = 0;
        EchoHasil::where('kedaluwarsa_at', '<', now())->chunkById(200, function ($daftar) use (&$jumlah) {
            foreach ($daftar as $h) {
                $h->delete(); // event deleting ikut menghapus berkas
                $jumlah++;
            }
        });

        // Berkas tanpa baris data dan lebih tua dari masa berlaku
        $disk = Storage::disk('public');
        $batas = now()->subHours(EchoHasil::MASA_BERLAKU_JAM + 1)->timestamp;
        $dipakai = EchoHasil::pluck('gambar')->merge(EchoHasil::whereNotNull('gambar_og')->pluck('gambar_og'))->flip();
        $yatim = 0;
        foreach ($disk->files('echo/hasil') as $f) {
            if (!isset($dipakai[$f]) && $disk->lastModified($f) < $batas) {
                $disk->delete($f);
                $yatim++;
            }
        }

        $this->info("Echo: {$jumlah} foto kedaluwarsa dihapus" . ($yatim ? ", {$yatim} berkas yatim dibersihkan." : '.'));
        return self::SUCCESS;
    }
}
