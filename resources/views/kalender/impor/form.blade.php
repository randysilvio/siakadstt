@extends('layouts.app')

@section('content')
@php $sumberAwal = old('sumber', 'excel'); @endphp
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3 flex-wrap gap-2">
        <div>
            <h3 class="mb-0 text-dark fw-bold uppercase">Impor Kalender Akademik</h3>
            <span class="text-muted small uppercase">Unggah · Periksa pratinjau · Simpan — bisa dibatalkan</span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.kalender.index') }}" class="btn btn-outline-dark rounded-0 px-3 fw-bold uppercase small">Kembali</a>
            <a href="{{ route('admin.kalender.impor.template') }}" class="btn btn-dark rounded-0 px-3 fw-bold uppercase small">Unduh Template Excel</a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success border-0 bg-success text-white py-2 px-3 rounded-0 mb-4 small shadow-sm">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger border-0 bg-danger text-white py-2 px-3 rounded-0 mb-4 small shadow-sm">{{ session('error') }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-0">
                <div class="card-header bg-white border-bottom p-0">
                    <ul class="nav nav-tabs border-0 small fw-bold uppercase" role="tablist">
                        @foreach(['excel' => 'Berkas Excel', 'teks' => 'Tempel Tabel', 'poster' => 'Foto Poster (AI)'] as $kunci => $label)
                            <li class="nav-item">
                                <button type="button" class="nav-link rounded-0 px-4 py-3 js-tab {{ $sumberAwal === $kunci ? 'active' : '' }}" data-sumber="{{ $kunci }}">{{ $label }}</button>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <form action="{{ route('admin.kalender.impor.pratinjau') }}" method="POST" enctype="multipart/form-data" class="card-body p-4" id="formImpor">
                    @csrf
                    <input type="hidden" name="sumber" id="sumber" value="{{ $sumberAwal }}">

                    <div class="js-panel" data-sumber="excel">
                        <label class="form-label small fw-bold uppercase">Berkas Excel (.xlsx / .xls / .csv)</label>
                        <input type="file" name="berkas" accept=".xlsx,.xls,.csv" class="form-control rounded-0 @error('berkas') is-invalid @enderror">
                        @error('berkas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="small text-muted mt-2">
                            Kolom yang dikenali: <strong>No</strong>, <strong>Kegiatan</strong>, <strong>Rincian</strong> (opsional), <strong>Waktu</strong>, <strong>Ket</strong>.
                            Bisa juga memakai kolom <strong>Tanggal Mulai</strong> &amp; <strong>Tanggal Selesai</strong>. Paling mudah: unduh template di kanan atas.
                        </div>
                    </div>

                    <div class="js-panel" data-sumber="teks">
                        <label class="form-label small fw-bold uppercase">Tempel tabel dari Excel / Word / Google Sheets</label>
                        <textarea name="teks" rows="12" class="form-control rounded-0 font-monospace small @error('teks') is-invalid @enderror"
                                  placeholder="Blok tabel di Excel atau Word (termasuk baris judul kolom), salin (Ctrl+C), lalu tempel (Ctrl+V) di sini.">{{ old('teks') }}</textarea>
                        @error('teks')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="js-panel" data-sumber="poster">
                        @if($posterAktif)
                            <label class="form-label small fw-bold uppercase">Gambar poster kalender (JPG / PNG)</label>
                            <input type="file" name="poster" accept="image/jpeg,image/png,image/webp" class="form-control rounded-0 @error('poster') is-invalid @enderror">
                            @error('poster')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="small text-muted mt-2">
                                Tabel pada gambar dibaca oleh AI (Claude). Hasil bacaan AI bisa keliru, jadi periksa setiap baris di halaman pratinjau
                                dengan membandingkannya ke poster yang ditampilkan di sampingnya. Gambar tidak disimpan di server.
                            </div>
                        @else
                            <div class="p-3 bg-light border small">
                                <div class="fw-bold mb-1">Fitur baca poster belum aktif.</div>
                                Untuk mengaktifkan, isi <code>ANTHROPIC_API_KEY</code> di berkas <code>.env</code> server (kunci API dari console.anthropic.com),
                                lalu jalankan <code>php artisan config:clear</code>. Sementara itu gunakan impor Excel atau tempel tabel.
                                @error('poster')<div class="text-danger mt-2">{{ $message }}</div>@enderror
                            </div>
                        @endif
                    </div>

                    <div class="d-flex align-items-center gap-3 mt-4">
                        <button type="submit" class="btn btn-primary rounded-0 px-4 fw-bold uppercase small" id="tombolUrai">Baca &amp; Tampilkan Pratinjau</button>
                        <span class="small text-muted">Belum ada yang disimpan pada langkah ini.</span>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-0 h-100">
                <div class="card-body p-4 small">
                    <div class="fw-bold uppercase mb-2">Cara kerja yang aman</div>
                    <ol class="ps-3 mb-3 text-muted">
                        <li class="mb-1">Data dibaca lalu ditampilkan sebagai pratinjau yang bisa Anda ubah.</li>
                        <li class="mb-1">Agenda yang mengatur sistem (Periode KRS beserta masa validasinya, input nilai, EDOM, PMB) diberi tanda dan dampaknya ditampilkan: tanggal lama → tanggal baru.</li>
                        <li class="mb-1">Disimpan sekaligus dalam satu transaksi. Bila satu baris gagal, tidak ada yang tersimpan.</li>
                        <li>Impor terakhir bisa dibatalkan: agenda hasil impor dihapus dan tanggal KRS/PMB dikembalikan.</li>
                    </ol>
                    <div class="p-2 bg-light border text-muted">
                        Agar KRS / input nilai ikut diatur, <strong>Tahun Akademik</strong> semesternya harus sudah dibuat. Begitu pula
                        <strong>Gelombang PMB</strong> untuk agenda pendaftaran. Bila belum ada, agenda tetap diimpor sebagai informasi.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-0 mt-4 mb-5">
        <div class="card-header bg-white border-bottom py-3"><span class="fw-bold uppercase small">Riwayat Impor</span></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead class="table-light text-uppercase">
                    <tr>
                        <th class="ps-4 text-muted">Waktu</th><th class="text-muted">Sumber</th><th class="text-muted">Hasil</th><th class="text-muted">Oleh</th><th class="text-end pe-4 text-muted">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayat as $r)
                        <tr class="{{ $r->dibatalkan_at ? 'text-muted' : '' }}">
                            <td class="ps-4 font-monospace">{{ $r->created_at->translatedFormat('d M Y, H:i') }}</td>
                            <td>{{ \App\Models\KalenderImpor::SUMBER[$r->sumber] ?? $r->sumber }}@if($r->nama_berkas)<div class="text-muted text-truncate" style="max-width: 220px;">{{ $r->nama_berkas }}</div>@endif</td>
                            <td>{{ $r->jumlah_baru }} agenda baru{{ $r->jumlah_diperbarui ? ', ' . $r->jumlah_diperbarui . ' diperbarui' : '' }}</td>
                            <td>{{ $r->user?->name ?? '-' }}</td>
                            <td class="text-end pe-4">
                                @if($r->dibatalkan_at)
                                    <span class="badge bg-secondary rounded-0">DIBATALKAN {{ $r->dibatalkan_at->translatedFormat('d M, H:i') }}</span>
                                @elseif($r->bisaDibatalkan())
                                    <form action="{{ route('admin.kalender.impor.batalkan', $r) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm({{ \Illuminate\Support\Js::from('Batalkan impor ini? ' . $r->jumlah_baru . ' agenda hasil impor akan dihapus (termasuk yang sudah diubah manual), dan tanggal KRS/PMB yang ikut berubah dikembalikan seperti sebelum impor.') }});">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger rounded-0 fw-bold uppercase small">Batalkan impor</button>
                                    </form>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted uppercase">Belum pernah ada impor.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    (function () {
        var tab = document.querySelectorAll('.js-tab'), panel = document.querySelectorAll('.js-panel'), sumber = document.getElementById('sumber');
        function pilih(s) {
            sumber.value = s;
            tab.forEach(function (t) { t.classList.toggle('active', t.dataset.sumber === s); t.classList.toggle('text-dark', t.dataset.sumber !== s); });
            panel.forEach(function (p) { p.style.display = p.dataset.sumber === s ? '' : 'none'; });
        }
        tab.forEach(function (t) { t.addEventListener('click', function () { pilih(t.dataset.sumber); }); });
        pilih(sumber.value);
        document.getElementById('formImpor').addEventListener('submit', function () {
            var b = document.getElementById('tombolUrai');
            b.disabled = true;
            b.textContent = sumber.value === 'poster' ? 'AI sedang membaca poster… (±30–60 detik)' : 'Membaca…';
        });
    })();
</script>
@endsection
