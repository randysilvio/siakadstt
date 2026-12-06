<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/** Campaign bingkai Echo (twibbon) yang dikelola admin. */
class EchoCampaign extends Model
{
    use \App\Models\Concerns\TercatatAktivitas;

    /** Ukuran kanvas hasil per rasio (lebar × tinggi, piksel). */
    public const UKURAN = [
        '1:1'  => ['lebar' => 1080, 'tinggi' => 1080, 'label' => 'Persegi',     'guna' => 'Feed Instagram, Facebook, WhatsApp'],
        '4:5'  => ['lebar' => 1080, 'tinggi' => 1350, 'label' => 'Potret Feed', 'guna' => 'Feed Instagram (lebih tinggi)'],
        '9:16' => ['lebar' => 1080, 'tinggi' => 1920, 'label' => 'Story',       'guna' => 'Story/Status IG, WhatsApp, TikTok'],
    ];

    /** Slug yang tidak boleh dipakai karena bentrok dengan rute Echo. */
    public const SLUG_TERLARANG = ['hasil', 'admin', 'create', 'edit'];

    public const CACHE_ADA_AKTIF = 'echo:ada-aktif';

    protected $table = 'echo_campaigns';

    protected $fillable = ['judul', 'slug', 'deskripsi', 'caption', 'rasio', 'bingkai', 'mulai', 'selesai', 'is_aktif'];

    protected $casts = [
        'mulai' => 'datetime',
        'selesai' => 'datetime',
        'is_aktif' => 'boolean',
    ];

    protected static function booted(): void
    {
        $segarkan = fn () => Cache::forget(self::CACHE_ADA_AKTIF);
        static::saved($segarkan);
        static::deleting(function (self $c) {
            // berkas hasil pengunjung ikut dibersihkan (baris DB terhapus via cascade)
            $c->hasil()->get()->each->hapusBerkas();
            Storage::disk('public')->delete(array_filter([$c->bingkai]));
            \App\Support\EchoGambar::hapusOgCampaign($c->id);
        });
        static::deleted($segarkan);
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(EchoHasil::class, 'echo_campaign_id');
    }

    /** Campaign yang tampil di publik: aktif dan dalam masa tayang. */
    public function scopeTayang(Builder $q): Builder
    {
        return $q->where('is_aktif', true)
            ->where(fn ($w) => $w->whereNull('mulai')->orWhere('mulai', '<=', now()))
            ->where(fn ($w) => $w->whereNull('selesai')->orWhere('selesai', '>=', now()));
    }

    public static function adaYangTayang(): bool
    {
        try {
            return Cache::remember(self::CACHE_ADA_AKTIF, 300, fn () => self::tayang()->exists());
        } catch (\Throwable $e) {
            return false; // tabel belum dimigrasi: navbar publik tetap aman
        }
    }

    public function sedangTayang(): bool
    {
        return $this->status() === 'tayang';
    }

    /** tayang | terjadwal | berakhir | nonaktif */
    public function status(): string
    {
        if (!$this->is_aktif) {
            return 'nonaktif';
        }
        if ($this->mulai && $this->mulai->isFuture()) {
            return 'terjadwal';
        }
        if ($this->selesai && $this->selesai->isPast()) {
            return 'berakhir';
        }
        return 'tayang';
    }

    public function lebar(): int
    {
        return self::UKURAN[$this->rasio]['lebar'] ?? 1080;
    }

    public function tinggi(): int
    {
        return self::UKURAN[$this->rasio]['tinggi'] ?? 1080;
    }

    public function urlBingkai(): string
    {
        return asset('storage/' . $this->bingkai) . '?v=' . optional($this->updated_at)->timestamp;
    }

    public function labelAktivitas(): string
    {
        return 'Campaign Echo "' . $this->judul . '"';
    }
}
