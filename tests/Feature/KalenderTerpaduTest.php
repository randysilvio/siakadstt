<?php

use App\Models\EvaluasiSesi;
use App\Models\KegiatanAkademik;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\PmbPeriod;
use App\Models\Role;
use App\Models\TahunAkademik;
use App\Notifications\GeneralNotification;
use App\Services\KalenderImpor;
use App\Services\KalenderPengendali;
use App\Services\KelengkapanDataService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\SeedAkademik;

uses(SeedAkademik::class);

/** Acara Periode KRS lewat jalur yang sama dengan form kalender. */
function periodeKrs(array $d, int $mulai, int $selesai, ?int $batas = null): KegiatanAkademik
{
    return KalenderPengendali::simpan([
        'judul_kegiatan' => 'Periode KRS', 'jenis' => 'krs', 'tahun_akademik_id' => $d['ta']->id,
        'tanggal_mulai' => now()->addDays($mulai)->toDateString(), 'tanggal_selesai' => now()->addDays($selesai)->toDateString(),
        'batas_validasi' => $batas === null ? null : now()->addDays($batas)->toDateString(),
        'target_roles' => [Role::where('name', 'mahasiswa')->value('id')],
    ], null, false);
}

function judulNotifikasi(string $judul): Closure
{
    return fn (GeneralNotification $n) => $n->title === $judul;
}

test('Periode KRS satu siklus: dosen wali memvalidasi setelah pengisian ditutup sampai batas validasi; Admin selalu bisa', function () {
    $d = $this->seedAkademik();
    $d['mhs']->mataKuliahs()->attach($d['mk']->id, ['tahun_akademik_id' => $d['ta']->id, 'nama_kelas' => 'A']);
    $d['mhs']->setStatusKrs($d['ta']->id, 'Menunggu Persetujuan');

    // Pengisian ditutup 2 hari lalu, batas validasi otomatis = +7 hari setelahnya → masih masa validasi
    $k = periodeKrs($d, -10, -2);
    expect(KalenderPengendali::batasValidasi($k)->toDateString())->toBe(now()->addDays(5)->toDateString())
        ->and(KalenderPengendali::masaValidasiBerjalan($k))->toBeTrue();
    $this->actingAs($d['dUser'], 'sanctum')->postJson("/api/krs/validasi/{$d['mhs']->id}", ['status' => 'Setujui'])->assertOk();

    // Batas validasi dimajukan ke kemarin → dosen wali terkunci, Admin tetap bisa
    $d['mhs']->setStatusKrs($d['ta']->id, 'Menunggu Persetujuan');
    KalenderPengendali::simpan(['judul_kegiatan' => 'Periode KRS', 'jenis' => 'krs', 'tahun_akademik_id' => $d['ta']->id,
        'tanggal_mulai' => now()->subDays(10)->toDateString(), 'tanggal_selesai' => now()->subDays(2)->toDateString(),
        'batas_validasi' => now()->subDay()->toDateString(), 'target_roles' => $k->roles->pluck('id')->all()], $k, false);
    $r = $this->actingAs($d['dUser'], 'sanctum')->postJson("/api/krs/validasi/{$d['mhs']->id}", ['status' => 'Setujui'])->assertStatus(422);
    expect($r->json('message'))->toContain('sudah ditutup');
    $this->actingAs($d['dUser'], 'sanctum')->deleteJson("/api/krs/validasi/{$d['mhs']->id}/mk/{$d['mk']->id}")->assertStatus(422);
    $this->actingAs($d['admin'], 'sanctum')->postJson("/api/krs/validasi/{$d['mhs']->id}", ['status' => 'Setujui'])->assertOk();

    // Batas validasi tidak boleh sebelum pengisian ditutup
    $this->actingAs($d['admin'])->put(route('admin.kalender.update', $k), [
        'judul_kegiatan' => 'Periode KRS', 'jenis' => 'krs', 'tahun_akademik_id' => $d['ta']->id, 'target_roles' => $k->roles->pluck('id')->all(),
        'tanggal_mulai' => now()->subDays(10)->toDateString(), 'tanggal_selesai' => now()->subDays(2)->toDateString(), 'batas_validasi' => now()->subDays(3)->toDateString(),
    ])->assertSessionHasErrors('batas_validasi');
});

test('KRS yang ditolak bisa direvisi setelah pengisian ditutup selama masa validasi; selain itu tetap tertutup', function () {
    $d = $this->seedAkademik();
    Pembayaran::create(['mahasiswa_id' => $d['mhs']->id, 'user_id' => $d['mUser']->id, 'jumlah' => 1, 'semester' => 'x', 'status' => 'lunas', 'jenis_pembayaran' => 'spp']);
    $d['mhs']->mataKuliahs()->attach($d['mk']->id, ['tahun_akademik_id' => $d['ta']->id, 'nama_kelas' => 'A']);
    $d['mhs']->setStatusKrs($d['ta']->id, 'Ditolak', 'Pindah ke kelas B', $d['dUser']->id);
    $k = periodeKrs($d, -10, -1); // pengisian ditutup kemarin, validasi & revisi sampai +6 hari
    $kirim = fn (array $mk, array $kelas) => $this->actingAs($d['mUser'], 'sanctum')->postJson('/api/krs/submit', ['mata_kuliahs' => $mk, 'nama_kelas' => $kelas]);

    $saya = $this->actingAs($d['mUser'], 'sanctum')->getJson('/api/krs/saya')->assertOk();
    expect($saya->json('periode.revisi'))->toBeTrue()->and($saya->json('periode.batas_revisi'))->toBe(now()->addDays(6)->toDateString())
        ->and($saya->json('bisa_ubah'))->toBeTrue();
    $this->actingAs($d['mUser'])->get(route('krs.index'))->assertOk()->assertSee('Masa revisi KRS');

    // Revisi tidak boleh mengosongkan KRS (setelah pengisian ditutup, KRS kosong tidak bisa diisi lagi)
    $kirim([], [])->assertStatus(422);
    $kirim([$d['mk']->id], [$d['mk']->id => 'B'])->assertOk();
    expect($d['mhs']->fresh()->statusKrsPada($d['ta']->id))->toBe('Menunggu Persetujuan');

    // Sudah diajukan ulang (bukan Ditolak) → kembali tertutup seperti mahasiswa lain
    $kirim([$d['mk']->id], [$d['mk']->id => 'A'])->assertForbidden();

    // Saklar tutup darurat menang atas masa revisi
    $d['mhs']->setStatusKrs($d['ta']->id, 'Ditolak', 'x', $d['dUser']->id);
    Pengaturan::set('status_krs', 'tutup');
    $kirim([$d['mk']->id], [$d['mk']->id => 'A'])->assertForbidden();
    Pengaturan::set('status_krs', 'buka');

    // Masa validasi lewat → revisi tertutup
    KegiatanAkademik::whereKey($k->id)->update(['batas_validasi' => now()->subDay()->toDateString()]);
    $kirim([$d['mk']->id], [$d['mk']->id => 'A'])->assertForbidden();
});

test('form Tahun Akademik, Gelombang PMB, dan Sesi EDOM mencatat tanggalnya di kalender (cukup diisi sekali)', function () {
    Notification::fake();
    $d = $this->seedAkademik();

    $t = fn (int $hari) => now()->addDays($hari)->toDateString();
    $this->actingAs($d['admin'])->post(route('admin.tahun-akademik.store'), [
        'tahun' => '2026/2027', 'semester' => 'Genap', 'tanggal_mulai_krs' => $t(30), 'tanggal_selesai_krs' => $t(34), 'batas_validasi' => $t(41),
    ])->assertRedirect()->assertSessionHas('success', fn ($p) => str_contains($p, 'validasi & revisi sampai ' . now()->addDays(41)->translatedFormat('d M Y')));
    $genap = TahunAkademik::where('semester', 'Genap')->firstOrFail();
    $krs = KalenderPengendali::pengendaliKrs($genap);
    expect($krs)->not->toBeNull()
        ->and($krs->batas_validasi->toDateString())->toBe($t(41))
        ->and($krs->roles->pluck('name')->all())->toContain('mahasiswa', 'dosen', 'admin');
    Notification::assertSentTo($d['mUser'], GeneralNotification::class, judulNotifikasi('Agenda Akademik Baru'));

    // Ubah dari form Tahun Akademik → acara yang sama berubah; ubah dari kalender → Tahun Akademik ikut
    $this->actingAs($d['admin'])->put(route('admin.tahun-akademik.update', $genap), [
        'tahun' => '2026/2027', 'semester' => 'Genap', 'tanggal_mulai_krs' => $t(30), 'tanggal_selesai_krs' => $t(37),
    ])->assertRedirect();
    expect(KegiatanAkademik::where('jenis', 'krs')->where('tahun_akademik_id', $genap->id)->count())->toBe(1)
        ->and($krs->fresh()->tanggal_selesai->toDateString())->toBe($t(37))
        ->and($krs->fresh()->batas_validasi)->toBeNull();
    $this->actingAs($d['admin'])->put(route('admin.kalender.update', $krs), [
        'judul_kegiatan' => $krs->judul_kegiatan, 'jenis' => 'krs', 'tahun_akademik_id' => $genap->id, 'target_roles' => $krs->roles->pluck('id')->all(),
        'tanggal_mulai' => $t(30), 'tanggal_selesai' => $t(39),
    ])->assertRedirect();
    expect($genap->fresh()->tanggal_selesai_krs)->toStartWith($t(39));

    // Gelombang PMB
    $this->actingAs($d['admin'])->post(route('admin.pmb-periods.store'), [
        'nama_gelombang' => 'Gelombang 1', 'tahun_pmb' => 2027, 'tanggal_buka' => $t(1), 'tanggal_tutup' => $t(60), 'biaya_pendaftaran' => 0, 'jenis_ujian' => 'offline',
    ])->assertRedirect();
    $p = PmbPeriod::where('tahun_pmb', 2027)->firstOrFail();
    expect(KalenderPengendali::pengendaliPmb($p)?->tanggal_selesai->toDateString())->toBe($t(60));
    $this->actingAs($d['admin'])->delete(route('admin.pmb-periods.destroy', $p))->assertRedirect();
    expect(KegiatanAkademik::where('jenis', 'pmb')->count())->toBe(0);

    // Sesi EDOM aktif → Periode EDOM; sesi aktif kedua pada semester yang sama tidak membuat acara kembar
    $isiSesi = ['tahun_akademik_id' => $d['ta']->id, 'tanggal_mulai' => now()->toDateString(), 'tanggal_selesai' => now()->addDays(14)->toDateString(), 'is_active' => 1];
    $this->actingAs($d['admin'])->post(route('admin.evaluasi-sesi.store'), ['nama_sesi' => 'EDOM Ganjil'] + $isiSesi)->assertRedirect();
    $sesi = EvaluasiSesi::where('nama_sesi', 'EDOM Ganjil')->firstOrFail();
    expect(KalenderPengendali::pengendaliEdom($sesi)?->judul_kegiatan)->toBe('EDOM Ganjil');
    $this->actingAs($d['admin'])->post(route('admin.evaluasi-sesi.store'), ['nama_sesi' => 'EDOM Susulan'] + $isiSesi)
        ->assertSessionHas('success', fn ($p) => str_contains($p, 'tidak dicatat di Kalender Akademik'));
    expect(KegiatanAkademik::where('jenis', 'edom')->count())->toBe(1);
    $this->actingAs($d['admin'])->put(route('admin.evaluasi-sesi.update', $sesi), ['nama_sesi' => 'EDOM Ganjil (diperpanjang)'] + array_merge($isiSesi, ['tanggal_selesai' => now()->addDays(20)->toDateString()]))->assertRedirect();
    expect(\Carbon\Carbon::parse($sesi->fresh()->tanggal_selesai)->toDateString())->toBe($t(20))
        ->and(KalenderPengendali::pengendaliEdom($sesi)->judul_kegiatan)->toBe('EDOM Ganjil (diperpanjang)');
    $this->actingAs($d['admin'])->delete(route('admin.evaluasi-sesi.destroy', $sesi))->assertRedirect();
    expect(KegiatanAkademik::where('jenis', 'edom')->count())->toBe(0);

    // Tahun Akademik dihapus → acara pengendalinya ikut terhapus
    $this->actingAs($d['admin'])->delete(route('admin.tahun-akademik.destroy', $genap))->assertRedirect();
    expect(KegiatanAkademik::where('tahun_akademik_id', $genap->id)->count())->toBe(0);
});

test('Admin diingatkan bila Periode KRS segera dibuka tetapi semesternya belum aktif; dosen diingatkan H-1 batas validasi', function () {
    $d = $this->seedAkademik();
    $kUser = $this->buatUser('Kaprodi', 'kap@x.test', ['kaprodi']);
    $genap = TahunAkademik::create(['tahun' => '2026/2027', 'semester' => 'Genap', 'is_active' => false, 'tanggal_mulai_krs' => now()->addDays(2), 'tanggal_selesai_krs' => now()->addDays(10)]);
    $acaraGenap = KalenderPengendali::simpan(['judul_kegiatan' => 'KRS Genap', 'jenis' => 'krs', 'tahun_akademik_id' => $genap->id,
        'tanggal_mulai' => now()->addDays(2)->toDateString(), 'tanggal_selesai' => now()->addDays(10)->toDateString(), 'target_roles' => [Role::where('name', 'mahasiswa')->value('id')]], null, false);
    periodeKrs($d, -20, -6); // semester aktif: batas validasi otomatis = besok

    $butir = collect(app(KelengkapanDataService::class)->ringkasan(true)['butir'])->pluck('kunci');
    expect($butir)->toContain('krs_ta_nonaktif_' . $acaraGenap->id);

    Notification::fake();
    $this->artisan('siakad:pengingat-kalender')->assertSuccessful();
    $this->artisan('siakad:pengingat-kalender')->assertSuccessful();
    Notification::assertSentToTimes($d['admin'], GeneralNotification::class, 1);
    Notification::assertSentTo($d['admin'], GeneralNotification::class, judulNotifikasi('Semester Belum Diaktifkan'));
    Notification::assertSentTo($d['dUser'], GeneralNotification::class, judulNotifikasi('Pengingat Validasi KRS'));
    Notification::assertSentTo($kUser, GeneralNotification::class, judulNotifikasi('Pengingat Validasi KRS'));
    Notification::assertNotSentTo($d['mUser'], GeneralNotification::class, judulNotifikasi('Pengingat Validasi KRS'));
});

test('kalender memperingatkan bila EDOM berakhir sebelum periode input nilai ditutup', function () {
    $d = $this->seedAkademik();
    $isi = fn (string $jenis, int $selesai) => [
        'judul_kegiatan' => $jenis, 'jenis' => $jenis, 'tahun_akademik_id' => $d['ta']->id, 'target_roles' => [Role::where('name', 'mahasiswa')->value('id')],
        'tanggal_mulai' => now()->toDateString(), 'tanggal_selesai' => now()->addDays($selesai)->toDateString(),
    ];
    $this->actingAs($d['admin'])->post(route('admin.kalender.store'), $isi('input_nilai', 20))->assertSessionMissing('warning');
    $this->actingAs($d['admin'])->post(route('admin.kalender.store'), $isi('edom', 10))->assertSessionHas('warning', fn ($p) => str_contains($p, 'sebelum periode input nilai ditutup'));
    $edom = KegiatanAkademik::where('jenis', 'edom')->first();
    $this->actingAs($d['admin'])->put(route('admin.kalender.update', $edom), $isi('edom', 25))->assertSessionMissing('warning');
});

test('acara lama berjenis validasi_krs digabung menjadi batas validasi Periode KRS', function () {
    $d = $this->seedAkademik();
    $krs = periodeKrs($d, -5, 5);
    $id = DB::table('kegiatan_akademik')->insertGetId(['judul_kegiatan' => 'Validasi KRS', 'jenis' => 'validasi_krs', 'tahun_akademik_id' => $d['ta']->id,
        'tanggal_mulai' => now()->subDays(5)->toDateString(), 'tanggal_selesai' => now()->addDays(12)->toDateString(), 'created_at' => now(), 'updated_at' => now()]);

    expect(KalenderPengendali::gabungkanValidasiLama())->toBe(1);
    expect($krs->fresh()->batas_validasi->toDateString())->toBe(now()->addDays(12)->toDateString());
    $lama = KegiatanAkademik::find($id);
    expect($lama->jenis)->toBe('informasi')->and($lama->tahun_akademik_id)->toBeNull()->and($lama->deskripsi)->toContain('menyatu dengan agenda Periode KRS');
});

test('impor: baris "Validasi KRS" menjadi batas validasi Periode KRS semester yang sama', function () {
    Notification::fake();
    $d = $this->seedAkademik();
    $teks = "KALENDER AKADEMIK SEMESTER GANJIL T.A 2026/2027\nNo\tKegiatan\tWaktu\tKet\n"
        . "1\tPengisian KRS\t1–10 Januari 2027\tSiap\n"
        . "2\tValidasi KRS oleh Dosen Wali\t5–20 Januari 2027\tSiap\n";
    $h = KalenderImpor::dariTeks($teks);
    $kandidat = KalenderImpor::analisis(KalenderImpor::susunKandidat($h['baris'], $h['judul_dokumen'])['kandidat']);

    $krs = collect($kandidat)->firstWhere('jenis', 'krs');
    $validasi = collect($kandidat)->firstWhere('sumber_no', '2');
    expect($krs['batas_validasi'])->toBe('2027-01-20')
        ->and($krs['galat'])->toBe([])
        ->and($krs['dampak'])->toContain('s.d. 20 Jan 2027')
        ->and($validasi['jenis'])->toBe('informasi')
        ->and(implode(' ', $validasi['catatan']))->toContain('bagian dari Periode KRS');

    $impor = KalenderImpor::simpan($kandidat, [Role::where('name', 'mahasiswa')->value('id')], 'teks');
    $acara = KalenderPengendali::pengendaliKrs($d['ta']);
    expect($acara->batas_validasi->toDateString())->toBe('2027-01-20');

    KalenderImpor::batalkan($impor->fresh());
    expect(KalenderPengendali::pengendaliKrs($d['ta']))->toBeNull();
});
