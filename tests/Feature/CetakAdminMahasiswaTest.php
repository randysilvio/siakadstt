<?php

use App\Models\DokumenTerbit;
use App\Models\Mahasiswa;
use Tests\Concerns\SeedAkademik;

uses(SeedAkademik::class);

test('admin mencetak KRS mahasiswa yang sudah disetujui tanpa mengubah KRS maupun nilai', function () {
    $d = $this->seedAkademik();
    $this->ambilDanSetujui($d);
    $d['mhs']->mataKuliahs()->updateExistingPivot($d['mk']->id, ['nilai' => 'A']);

    $this->actingAs($d['admin'])
        ->get(route('admin.mahasiswa.cetak-krs', [$d['mhs'], 'tahun_akademik_id' => $d['ta']->id]))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $pivot = $d['mhs']->mataKuliahs()->first()->pivot;
    expect($pivot->nilai)->toBe('A')->and($pivot->nama_kelas)->toBe('A')
        ->and(DokumenTerbit::where('jenis', 'KRS')->where('mahasiswa_id', $d['mhs']->id)->count())->toBe(1);
});

test('KRS yang belum disetujui tidak dapat dicetak admin, dan non-admin ditolak', function () {
    $d = $this->seedAkademik();
    $d['mhs']->mataKuliahs()->attach($d['mk']->id, ['tahun_akademik_id' => $d['ta']->id, 'nama_kelas' => 'A']);

    $this->actingAs($d['admin'])->get(route('admin.mahasiswa.cetak-krs', $d['mhs']))
        ->assertRedirect(route('admin.mahasiswa.index', ['search' => $d['mhs']->nim]))
        ->assertSessionHas('error');

    $this->actingAs($d['mUser'])->get(route('admin.mahasiswa.cetak-krs', $d['mhs']))->assertRedirect(route('dashboard'));
});

test('surat aktif: nomor berikutnya diusulkan, nomor milik mahasiswa lain ditolak, dan riwayat menampilkan nomor yang keluar', function () {
    $d = $this->seedAkademik();
    $lain = Mahasiswa::create([
        'user_id' => $this->buatUser('Mhs B', 'b@x.test', ['mahasiswa'])->id, 'nim' => '2026TH002', 'nama_lengkap' => 'Mhs B',
        'program_studi_id' => $d['prodi']->id, 'status_mahasiswa' => 'Aktif', 'tahun_masuk' => 2026,
        'jenis_kelamin' => 'P', 'nama_ibu_kandung' => 'Ibu',
    ]);

    expect(DokumenTerbit::nomorSuratAktifBerikutnya())->toBe('001');

    $this->actingAs($d['admin'])
        ->get(route('admin.mahasiswa.cetak-surat-aktif', [$d['mhs'], 'nomor_surat' => '014', 'keperluan' => 'Beasiswa']))
        ->assertOk();
    expect(DokumenTerbit::nomorSuratAktifBerikutnya())->toBe('015');

    // "14" = "014" → dipakai Mhs A, ditolak untuk Mhs B
    $this->actingAs($d['admin'])
        ->get(route('admin.mahasiswa.cetak-surat-aktif', [$lain, 'nomor_surat' => '14', 'keperluan' => 'Tunjangan']))
        ->assertRedirect()->assertSessionHas('error');
    expect(DokumenTerbit::where('jenis', 'SURATAKTIF')->count())->toBe(1);

    // Mahasiswa yang sama boleh cetak ulang dengan nomor yang sama
    $this->actingAs($d['admin'])
        ->get(route('admin.mahasiswa.cetak-surat-aktif', [$d['mhs'], 'nomor_surat' => '014', 'keperluan' => 'Beasiswa']))
        ->assertOk();

    // Wajib diisi
    $this->actingAs($d['admin'])
        ->get(route('admin.mahasiswa.cetak-surat-aktif', $lain))
        ->assertRedirect()->assertSessionHas('error');

    $this->actingAs($d['admin'])->get(route('admin.mahasiswa.riwayat-surat-aktif'))
        ->assertOk()->assertSee('014/')->assertSee('Mhs A')->assertSee('Beasiswa')->assertSee('015/');

    $this->actingAs($d['admin'])->get(route('admin.mahasiswa.riwayat-surat-aktif', ['search' => '2026TH002']))
        ->assertOk()->assertDontSee('Beasiswa');

    $this->actingAs($d['admin'])->get(route('admin.mahasiswa.index'))
        ->assertOk()->assertSee('value="015"', false)->assertSee(route('admin.mahasiswa.cetak-krs', $d['mhs']));
});
