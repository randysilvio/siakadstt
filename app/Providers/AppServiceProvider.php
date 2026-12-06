<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Laravel 10 membutuhkan doctrine/dbal untuk ->change() kecuali operasi skema native diaktifkan.
        // Tanpa ini, `php artisan migrate` pada server baru (MySQL) gagal di migrasi yang mengubah kolom.
        Schema::useNativeSchemaOperationsIfPossible();

        $this->app->singleton(\App\Services\Push\PushFcm::class);
        $this->app->singleton(\App\Services\Push\AntrianPush::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Paginasi seragam SIAKAD (Bootstrap 5, Indonesia, filter dipertahankan): resources/views/vendor/pagination
        Paginator::useBootstrapFive();
        Paginator::defaultView('pagination::siakad');
        Paginator::defaultSimpleView('pagination::siakad-sederhana');

        // Daftar data seragam: pencarian cerdas multi-kata + paginasi dengan pilihan jumlah per halaman (App\Support\DaftarCerdas)
        \Illuminate\Database\Eloquent\Builder::macro('cariCerdas', function (?string $kata, array $kolom) {
            /** @var \Illuminate\Database\Eloquent\Builder $this */
            return \App\Support\DaftarCerdas::terapkanCari($this, $kata, $kolom);
        });
        \Illuminate\Database\Eloquent\Builder::macro('halaman', function (int $bawaan = 15, string $namaHalaman = 'page') {
            /** @var \Illuminate\Database\Eloquent\Builder $this */
            return \App\Support\DaftarCerdas::halaman($this, $bawaan, $namaHalaman);
        });

        // Pengingat pengguna (baris tipis di bawah menu) disegarkan begitu status KRS / pembayaran mahasiswa berubah
        $segarkanPengingat = function ($model) {
            $userId = optional(\App\Models\Mahasiswa::find($model->mahasiswa_id))->user_id ?? $model->user_id ?? null;
            if ($userId) {
                \App\Services\PengingatPengguna::lupakan((int) $userId);
            }
        };
        \App\Models\KrsPersetujuan::saved($segarkanPengingat);
        \App\Models\Pembayaran::saved($segarkanPengingat);

        // Tanggal pada dokumen & notifikasi selalu berbahasa Indonesia (translatedFormat / isoFormat)
        Carbon::setLocale(config('app.locale', 'id'));

        // Batasi pemakaian chatbot agar kuota API tidak dihabiskan satu akun
        RateLimiter::for('chatbot', function (Request $request) {
            return Limit::perMinute(10)->by(optional($request->user())->id ?: $request->ip());
        });

        // Echo (twibbon publik): batasi unggahan hasil per IP agar penyimpanan tidak disalahgunakan
        RateLimiter::for('echo', function (Request $request) {
            $tolak = fn () => response()->json(['pesan' => 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi, atau pakai tombol "Unduh saja".'], 429);
            return [
                Limit::perMinute(6)->by('echo-m|' . $request->ip())->response($tolak),
                Limit::perHour(30)->by('echo-j|' . $request->ip())->response($tolak),
            ];
        });

        // Berbagi hitungan user online secara real-time ke semua file Blade
        View::composer('*', function ($view) {
            $onlineUsers = Cache::get('siakad-online-users-list', []);
            $view->with('onlineUsersCount', count($onlineUsers));
        });
    }
}
