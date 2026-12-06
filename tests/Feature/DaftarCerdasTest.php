<?php

use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Role;
use App\Models\User;
use App\Services\PengingatPengguna;
use App\Support\DaftarCerdas;
use Tests\Concerns\SeedAkademik;

uses(SeedAkademik::class);

test('pencarian cerdas: semua kata harus cocok di salah satu kolom, frasa berkutip utuh, wildcard pengguna tidak berlaku', function () {
    $d = $this->seedAkademik();
    MataKuliah::create(['kurikulum_id' => $d['mk']->kurikulum_id, 'kode_mk' => 'TH205', 'nama_mk' => 'Teologi Sistematika', 'sks' => 2, 'semester' => 3, 'dosen_id' => $d['dosen']->id]);
    MataKuliah::create(['kurikulum_id' => $d['mk']->kurikulum_id, 'kode_mk' => 'TH206', 'nama_mk' => 'Sistematika Teologi Praktis', 'sks' => 2, 'semester' => 3, 'dosen_id' => $d['dosen']->id]);
    $cari = fn (string $kata) => MataKuliah::query()->cariCerdas($kata, ['nama_mk', 'kode_mk', 'dosen.nama_lengkap'])->pluck('kode_mk')->sort()->values()->all();

    expect($cari('teologi sistematika'))->toBe(['TH205', 'TH206'])     // urutan kata bebas
        ->and($cari('"teologi sistematika"'))->toBe(['TH205'])          // frasa utuh
        ->and($cari('sistematika th206'))->toBe(['TH206'])              // kata cocok di kolom berbeda
        ->and($cari('dogmatika "dosen a"'))->toBe(['TH101'])            // kolom relasi
        ->and($cari('100%'))->toBe([])->and($cari('_'))->toBe([])       // % dan _ dibaca sebagai huruf biasa
        ->and($cari('   '))->toHaveCount(4);                            // kosong = tanpa saringan
    expect(DaftarCerdas::pecahKata('a "b c" a A d'))->toBe(['a', 'b c', 'd']);
});

test('paginasi standar: jumlah per halaman dari daftar pilihan, diingat per halaman, dan halaman kelewat batas dikembalikan ke halaman terakhir', function () {
    $d = $this->seedAkademik();
    $this->actingAs($d['admin']);
    foreach (range(1, 30) as $i) {
        User::factory()->create(['name' => "Pengguna Uji {$i}"]);
    }

    $this->get('/admin/user?per_page=25&search=pengguna+uji')->assertOk()
        ->assertSee('Menampilkan 1–25 dari 30 data')->assertSee('30 data ditemukan');
    $this->get('/admin/user?search=pengguna+uji')->assertOk()->assertSee('Menampilkan 1–25 dari 30 data'); // pilihan 25 diingat
    $this->get('/admin/user?per_page=7&search=pengguna+uji')->assertOk()->assertSee('Menampilkan 1–25 dari 30 data'); // 7 bukan pilihan sah
    $this->get('/admin/user?per_page=10&search=pengguna+uji&page=99')->assertOk()->assertSee('Menampilkan 21–30 dari 30 data');
});

test('semua halaman daftar utama memakai bar filter standar dan tetap terbuka dengan pencarian multi-kata', function () {
    $d = $this->seedAkademik();
    $this->actingAs($d['admin']);
    foreach (['/admin/mahasiswa', '/admin/dosen', '/admin/user', '/admin/mata-kuliah', '/admin/kalender', '/admin/tahun-akademik',
        '/admin/pengumuman', '/admin/evaluasi-sesi', '/admin/evaluasi-pertanyaan', '/notifikasi'] as $uri) {
        $this->get($uri . '?search=mhs+"teologi"&per_page=50')->assertOk()->assertSee('role="search" data-filter-bar', false);
    }
    $this->get('/admin/mahasiswa?search=mhs+2026TH001')->assertOk()->assertSee('2026TH001')->assertSee('1 data ditemukan', false);
});

test('pengingat pengguna: hanya hal yang perlu ditindaklanjuti, sesuai peran, dan langsung segar saat status berubah', function () {
    $d = $this->seedAkademik();
    $pengingat = fn (User $u) => collect(app(PengingatPengguna::class)->untuk($u))->pluck('kunci')->all();

    // Mahasiswa aktif, KRS dibuka, belum mengajukan → diingatkan; tampil tipis di dashboard, tidak di halaman KRS sendiri
    expect($pengingat($d['mUser']))->toBe(['krs-belum']);
    $this->actingAs($d['mUser'])->get('/dashboard')->assertOk()->assertSee('Anda belum mengajukan KRS')->assertSee('Sembunyikan sampai besok');

    // Setelah mengajukan, pengingat hilang tanpa menunggu cache habis; dosen wali kini diingatkan
    $d['mhs']->mataKuliahs()->attach($d['mk']->id, ['tahun_akademik_id' => $d['ta']->id, 'nama_kelas' => 'A']);
    $d['mhs']->setStatusKrs($d['ta']->id, 'Menunggu Persetujuan');
    expect($pengingat($d['mUser']))->toBe([])->and($pengingat($d['dUser']))->toContain('krs-wali');

    // Ditolak + tagihan belum lunas → dua butir "perhatian"
    $d['mhs']->setStatusKrs($d['ta']->id, 'Ditolak', 'Ganti kelas', $d['dUser']->id);
    Pembayaran::create(['mahasiswa_id' => $d['mhs']->id, 'user_id' => $d['mUser']->id, 'jumlah' => 1, 'semester' => 'x', 'status' => 'menunggu_konfirmasi', 'jenis_pembayaran' => 'spp']);
    expect($pengingat($d['mUser']))->toBe(['bayar', 'krs-ditolak']);

    // Keuangan: bukti menunggu verifikasi. Admin: saklar darurat tertutup.
    $keuangan = User::factory()->create();
    $keuangan->roles()->attach(Role::firstOrCreate(['name' => 'keuangan'], ['display_name' => 'Keuangan'])->id);
    expect($pengingat($keuangan))->toBe(['verifikasi-bayar']);
    Pengaturan::updateOrCreate(['key' => 'status_krs'], ['value' => 'tutup']);
    Pengaturan::clearCache();
    PengingatPengguna::lupakan($d['admin']->id);
    expect($pengingat($d['admin']))->toContain('saklar-krs');
});
