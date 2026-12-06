<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Foto hasil Echo milik pengunjung. Disimpan 24 jam untuk tautan berbagi, lalu dihapus otomatis. */
class EchoHasil extends Model
{
    public const MASA_BERLAKU_JAM = 24;

    protected $table = 'echo_hasil';

    protected $fillable = ['echo_campaign_id', 'kode', 'gambar', 'gambar_og', 'kedaluwarsa_at'];

    protected $casts = ['kedaluwarsa_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleting(fn (self $h) => $h->hapusBerkas());
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EchoCampaign::class, 'echo_campaign_id');
    }

    public function kedaluwarsa(): bool
    {
        return $this->kedaluwarsa_at->isPast();
    }

    public function hapusBerkas(): void
    {
        Storage::disk('public')->delete(array_filter([$this->gambar, $this->gambar_og]));
    }
}
