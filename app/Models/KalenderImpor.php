<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu kali impor Kalender Akademik (lihat App\Services\KalenderImpor). */
class KalenderImpor extends Model
{
    protected $table = 'kalender_impor';

    protected $fillable = [
        'user_id', 'sumber', 'nama_berkas', 'jumlah_baru', 'jumlah_diperbarui',
        'kegiatan_baru', 'cadangan', 'dibatalkan_at', 'dibatalkan_oleh',
    ];

    protected $casts = [
        'kegiatan_baru' => 'array',
        'cadangan' => 'array',
        'dibatalkan_at' => 'datetime',
    ];

    public const SUMBER = ['excel' => 'Berkas Excel', 'teks' => 'Tempel tabel', 'poster' => 'Poster (dibaca AI)'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    /** Hanya impor terakhir yang belum dibatalkan yang boleh dibatalkan (agar cadangan tidak saling menimpa). */
    public function bisaDibatalkan(): bool
    {
        return !$this->dibatalkan_at
            && !static::whereNull('dibatalkan_at')->where('id', '>', $this->id)->exists();
    }
}
