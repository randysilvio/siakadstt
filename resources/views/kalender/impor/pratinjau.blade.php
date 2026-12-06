@extends('layouts.app')

@section('content')
@php
    $JENIS = \App\Services\KalenderPengendali::JENIS;
    $PER_TA = \App\Services\KalenderPengendali::PER_TAHUN_AKADEMIK;
    $dipilih = collect($kandidat)->where('impor', true);
    $pengendali = $dipilih->where('jenis', '!=', 'informasi');
    $jumlahGalat = $dipilih->filter(fn ($k) => $k['galat'])->count();
    $jumlahDuplikat = collect($kandidat)->where('status', 'duplikat')->count();
    $jumlahPeringatan = $dipilih->filter(fn ($k) => $k['peringatan'])->count();
    $labelSumber = \App\Models\KalenderImpor::SUMBER[$sumber] ?? $sumber;
@endphp
<style>
    .impor-tabel td { vertical-align: top; }
    .impor-tabel .baris-pengendali > td:first-child { box-shadow: inset 4px 0 0 #212529; }
    .impor-tabel .baris-mati { opacity: .5; }
    .impor-tabel input[type=date] { min-width: 132px; }
    .impor-poster { position: sticky; top: 76px; max-height: calc(100vh - 96px); overflow: auto; }
    .catatan-baris li { margin-bottom: 2px; }
</style>
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-3 mt-3 flex-wrap gap-2">
        <div>
            <h3 class="mb-0 text-dark fw-bold uppercase">Pratinjau Impor Kalender</h3>
            <span class="text-muted small uppercase">{{ $labelSumber }}{{ $nama_berkas ? ' · ' . $nama_berkas : '' }} · belum ada yang disimpan</span>
        </div>
        <a href="{{ route('admin.kalender.impor.form') }}" class="btn btn-outline-dark rounded-0 px-3 fw-bold uppercase small">Batal &amp; Kembali</a>
    </div>

    @if(!empty($pesanGalat))
        <div class="alert alert-danger border-0 bg-danger text-white py-2 px-3 rounded-0 mb-3 small shadow-sm">{{ $pesanGalat }}</div>
    @endif

    <div class="row g-3 mb-3">
        @foreach([
            ['Baris terbaca', count($kandidat), 'bg-dark text-white'],
            ['Akan diimpor', $dipilih->count(), 'bg-white'],
            ['Mengatur sistem', $pengendali->count(), 'bg-white'],
            ['Perlu diperbaiki', $jumlahGalat, $jumlahGalat ? 'bg-danger text-white' : 'bg-white'],
            ['Perlu diperhatikan', $jumlahPeringatan, $jumlahPeringatan ? 'bg-warning' : 'bg-white'],
            ['Sudah ada', $jumlahDuplikat, 'bg-white'],
        ] as [$label, $nilai, $kelas])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card border-0 shadow-sm rounded-0 h-100 {{ $kelas }}">
                    <div class="card-body py-3 px-3">
                        <div class="small fw-bold uppercase opacity-75" style="font-size: 10px;">{{ $label }}</div>
                        <div class="fs-4 fw-bold font-monospace">{{ $nilai }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if(!empty($konteks['ta_teks']) || !empty($judul_dokumen))
        <div class="p-3 bg-light border small mb-3">
            @if(!empty($judul_dokumen))<div><span class="text-muted">Judul dokumen:</span> <strong>{{ \Illuminate\Support\Str::limit($judul_dokumen, 160) }}</strong></div>@endif
            @if(!empty($konteks['ta_teks']))
                <div><span class="text-muted">Semester terdeteksi:</span> <strong>{{ $konteks['ta_teks'] }}</strong>
                    @if(!empty($konteks['ta_id']))
                        — Tahun Akademik ditemukan di SIAKAD.
                    @else
                        — <span class="text-danger fw-bold">belum ada di SIAKAD.</span> Agenda KRS / input nilai / EDOM untuk semester ini disimpan sebagai informasi.
                        Bila ingin ikut mengatur sistem, <a href="{{ route('admin.tahun-akademik.create') }}" target="_blank">buat Tahun Akademiknya</a>, lalu klik <em>Periksa ulang</em> dan pilih jenisnya.
                    @endif
                </div>
            @endif
        </div>
    @endif

    <form action="{{ route('admin.kalender.impor.simpan') }}" method="POST" id="formSimpan">
        @csrf
        <input type="hidden" name="sumber" value="{{ $sumber }}">
        <input type="hidden" name="nama_berkas" value="{{ $nama_berkas }}">
        <input type="hidden" name="judul_dokumen" value="{{ \Illuminate\Support\Str::limit((string) $judul_dokumen, 250, '') }}">
        <input type="hidden" name="konteks_ta_teks" value="{{ $konteks['ta_teks'] ?? '' }}">
        @if($gambar)<input type="hidden" name="gambar" value="{{ $gambar }}">@endif

        <div class="row g-3">
            @if($gambar)
                <div class="col-xl-3 d-none d-xl-block">
                    <div class="impor-poster border bg-white p-2 shadow-sm">
                        <div class="small fw-bold uppercase text-muted mb-2">Poster asli — bandingkan tiap baris</div>
                        <img src="{{ $gambar }}" alt="Poster yang dibaca" class="img-fluid">
                    </div>
                </div>
            @endif
            <div class="{{ $gambar ? 'col-xl-9' : 'col-12' }}">
                @if($sumber === 'poster')
                    <div class="p-2 px-3 border border-warning bg-warning-subtle small mb-2">
                        <strong>Dibaca oleh AI.</strong> Periksa judul &amp; tanggal setiap baris dengan poster. Kolom "Teks asli" menunjukkan apa yang dibaca AI dari kolom waktu.
                    </div>
                @endif
                <div class="card border-0 shadow-sm rounded-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small impor-tabel">
                            <thead class="table-light text-uppercase">
                                <tr>
                                    <th class="ps-3" style="width: 34px;"><input type="checkbox" class="form-check-input" id="pilihSemua" title="Pilih semua"></th>
                                    <th style="width: 40px;">No</th>
                                    <th style="min-width: 360px;">Kegiatan</th>
                                    <th style="width: 140px;">Mulai</th>
                                    <th style="width: 140px;">Selesai</th>
                                    <th style="min-width: 230px;">Jenis &amp; sasaran</th>
                                    <th style="min-width: 260px;">Status &amp; catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($kandidat as $i => $k)
                                    @php $kendali = $k['jenis'] !== 'informasi'; @endphp
                                    <tr class="js-baris {{ $k['galat'] && $k['impor'] ? 'table-danger' : '' }} {{ $kendali ? 'baris-pengendali' : '' }} {{ $k['impor'] ? '' : 'baris-mati' }}" data-jenis-awal="{{ $k['jenis'] }}">
                                        <td class="ps-3">
                                            <input type="checkbox" name="rows[{{ $i }}][impor]" value="1" class="form-check-input js-impor" @checked($k['impor'])>
                                            <input type="hidden" name="rows[{{ $i }}][sumber_no]" value="{{ $k['sumber_no'] }}">
                                            <input type="hidden" name="rows[{{ $i }}][waktu_asli]" value="{{ $k['waktu_asli'] }}">
                                            <input type="hidden" name="rows[{{ $i }}][libur]" value="{{ $k['libur'] ? 1 : 0 }}">
                                            <input type="hidden" name="rows[{{ $i }}][catatan]" value="{{ implode("\n", $k['catatan']) }}">
                                        </td>
                                        <td class="font-monospace text-muted">{{ $k['sumber_no'] }}</td>
                                        <td>
                                            <input type="text" name="rows[{{ $i }}][judul]" value="{{ $k['judul'] }}" maxlength="255" class="form-control form-control-sm rounded-0 fw-semibold">
                                            <details class="mt-1">
                                                <summary class="text-muted text-truncate" style="font-size: 11px; max-width: 380px;">Deskripsi: {{ $k['deskripsi'] ? \Illuminate\Support\Str::limit(str_replace("\n", ' ', $k['deskripsi']), 70) : '(kosong)' }}</summary>
                                                <textarea name="rows[{{ $i }}][deskripsi]" rows="{{ max(2, min(6, substr_count((string) $k['deskripsi'], "\n") + 1)) }}" class="form-control form-control-sm rounded-0 mt-1" style="font-size: 12px;">{{ $k['deskripsi'] }}</textarea>
                                            </details>
                                            @if($k['waktu_asli'] !== '')
                                                <div class="text-muted mt-1" style="font-size: 11px;">Teks asli: <span class="font-monospace">{{ str_replace("\n", ' / ', $k['waktu_asli']) }}</span></div>
                                            @endif
                                        </td>
                                        <td><input type="date" name="rows[{{ $i }}][mulai]" value="{{ $k['mulai'] }}" class="form-control form-control-sm rounded-0 js-kendali"></td>
                                        <td><input type="date" name="rows[{{ $i }}][selesai]" value="{{ $k['selesai'] }}" class="form-control form-control-sm rounded-0 js-kendali"></td>
                                        <td>
                                            <select name="rows[{{ $i }}][jenis]" class="form-select form-select-sm rounded-0 js-jenis js-kendali" @disabled($k['libur']) title="{{ $k['libur'] ? 'Hari libur selalu informasi' : '' }}">
                                                @foreach($JENIS as $kunci => $label)
                                                    <option value="{{ $kunci }}" @selected($k['jenis'] === $kunci)>{{ $kunci === 'informasi' ? 'Informasi saja' : $label }}</option>
                                                @endforeach
                                            </select>
                                            @if($k['libur'])<input type="hidden" name="rows[{{ $i }}][jenis]" value="informasi">@endif
                                            <select name="rows[{{ $i }}][tahun_akademik_id]" class="form-select form-select-sm rounded-0 mt-1 js-ta js-kendali">
                                                <option value="">— Tahun Akademik —</option>
                                                @foreach($tahunAkademiks as $ta)
                                                    <option value="{{ $ta->id }}" @selected((int) $k['tahun_akademik_id'] === $ta->id)>{{ $ta->nama_semester }}{{ $ta->is_active ? ' (aktif)' : '' }}</option>
                                                @endforeach
                                            </select>
                                            <select name="rows[{{ $i }}][pmb_period_id]" class="form-select form-select-sm rounded-0 mt-1 js-pmb js-kendali">
                                                <option value="">— Gelombang PMB —</option>
                                                @foreach($pmbPeriods as $p)
                                                    <option value="{{ $p->id }}" @selected((int) $k['pmb_period_id'] === $p->id)>{{ $p->nama_gelombang }} ({{ $p->tahun_pmb }})</option>
                                                @endforeach
                                            </select>
                                            <label class="js-batas mt-1 mb-0 w-100">
                                                <span class="text-muted" style="font-size: 11px;">Batas validasi &amp; revisi (kosong = {{ \App\Services\KalenderPengendali::TENGGANG_VALIDASI }} hari setelah ditutup)</span>
                                                <input type="date" name="rows[{{ $i }}][batas_validasi]" value="{{ $k['batas_validasi'] ?? '' }}" class="form-control form-control-sm rounded-0 js-kendali">
                                            </label>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1 mb-1">
                                                @if($k['status'] === 'duplikat')
                                                    <span class="badge bg-secondary rounded-0">SUDAH ADA</span>
                                                @elseif($k['status'] === 'perbarui')
                                                    <span class="badge bg-dark rounded-0">MEMPERBARUI ACARA LAMA</span>
                                                @else
                                                    <span class="badge bg-success rounded-0">BARU</span>
                                                @endif
                                                @if($k['libur'])<span class="badge bg-light text-danger border rounded-0">LIBUR</span>@endif
                                                @if($kendali)<span class="badge bg-dark rounded-0"><i class="bi bi-gear-fill me-1"></i>MENGATUR SISTEM</span>@endif
                                            </div>
                                            @if($k['dampak'])
                                                <div class="border border-dark bg-light px-2 py-1 mb-1" style="font-size: 11.5px;">{{ $k['dampak'] }}</div>
                                            @endif
                                            <ul class="list-unstyled mb-0 catatan-baris" style="font-size: 11.5px;">
                                                @foreach($k['galat'] as $g)<li class="text-danger fw-semibold"><i class="bi bi-x-circle-fill me-1"></i>{{ $g }}</li>@endforeach
                                                @foreach($k['peringatan'] as $p)<li class="text-warning-emphasis fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $p }}</li>@endforeach
                                                @if($k['status'] === 'duplikat')<li class="text-muted">Agenda dengan judul &amp; tanggal mulai yang sama sudah ada. Centang hanya bila memang ingin {{ $kendali ? 'memperbaruinya' : 'menambah salinan' }}.</li>@endif
                                                @foreach($k['catatan'] as $c)<li class="text-muted">{{ $c }}</li>@endforeach
                                            </ul>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="row g-3 mt-1 mb-5">
                    <div class="col-lg-5">
                        <div class="card border-0 shadow-sm rounded-0 h-100">
                            <div class="card-body p-3 small">
                                <div class="fw-bold uppercase mb-2">Dapat dilihat oleh</div>
                                <div class="d-flex flex-wrap gap-3">
                                    @foreach($roles as $r)
                                        <label class="form-check mb-0">
                                            <input type="checkbox" name="peran[]" value="{{ $r->id }}" class="form-check-input" @checked(in_array($r->id, $peran, true))>
                                            <span class="form-check-label text-uppercase">{{ $r->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="text-muted mt-2">Berlaku untuk agenda baru. Acara pengendali lama yang diperbarui tetap memakai sasaran perannya sendiri. Penerima mendapat <strong>satu</strong> pemberitahuan ringkasan.</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm rounded-0 h-100 {{ $pengendali->count() ? 'border border-dark' : '' }}">
                            <div class="card-body p-3 small">
                                @if($pengendali->count())
                                    <div class="fw-bold uppercase mb-2"><i class="bi bi-gear-fill me-1"></i>Dampak ke sistem saat disimpan</div>
                                    <ul class="mb-2 ps-3">
                                        @foreach($pengendali as $k)
                                            <li class="mb-1">{{ $k['dampak'] ?? ($JENIS[$k['jenis']] . ' — lengkapi sasarannya') }}
                                                @foreach($k['peringatan'] as $p)<div class="text-warning-emphasis fw-semibold">{{ $p }}</div>@endforeach
                                            </li>
                                        @endforeach
                                    </ul>
                                    <label class="form-check mb-0 p-2 bg-light border">
                                        <input type="checkbox" name="setuju_dampak" value="1" class="form-check-input ms-0 me-2" id="setujuDampak">
                                        <span class="form-check-label fw-semibold">Saya sudah memeriksa dampak di atas dan ingin sistem mengikuti tanggal-tanggal ini.</span>
                                    </label>
                                @else
                                    <div class="fw-bold uppercase mb-1">Dampak ke sistem</div>
                                    <div class="text-muted">Tidak ada agenda yang mengatur sistem. Semua agenda hanya tampil di kalender.</div>
                                @endif
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                                    <button type="submit" class="btn btn-primary rounded-0 px-4 fw-bold uppercase small" id="tombolSimpan">Simpan {{ $dipilih->count() }} Agenda</button>
                                    <button type="submit" name="periksa" value="1" class="btn btn-outline-dark rounded-0 px-3 fw-bold uppercase small" id="tombolPeriksa">Periksa ulang</button>
                                    <span class="text-muted" id="infoPeriksa"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    (function () {
        var PER_TA = @json($PER_TA);
        var form = document.getElementById('formSimpan');
        var simpan = document.getElementById('tombolSimpan');
        var info = document.getElementById('infoPeriksa');

        function aturSasaran(tr) {
            var j = tr.querySelector('.js-jenis').value;
            tr.querySelector('.js-ta').style.display = PER_TA.indexOf(j) >= 0 ? '' : 'none';
            tr.querySelector('.js-pmb').style.display = j === 'pmb' ? '' : 'none';
            tr.querySelector('.js-batas').style.display = j === 'krs' ? '' : 'none';
        }

        // Dampak yang tampil harus sama dengan yang disimpan: perubahan pada agenda pengendali wajib "Periksa ulang".
        function wajibPeriksa() {
            simpan.disabled = true;
            simpan.textContent = 'Periksa ulang dulu';
            info.textContent = 'Ada perubahan pada agenda yang mengatur sistem — klik "Periksa ulang" untuk menghitung dampaknya.';
            info.className = 'text-danger fw-semibold';
        }

        document.querySelectorAll('.js-baris').forEach(function (tr) {
            aturSasaran(tr);
            var awal = tr.dataset.jenisAwal;
            tr.querySelectorAll('.js-kendali').forEach(function (el) {
                el.addEventListener('change', function () {
                    var sekarang = tr.querySelector('.js-jenis').value;
                    aturSasaran(tr);
                    if (awal !== 'informasi' || sekarang !== 'informasi') wajibPeriksa();
                });
            });
            tr.querySelector('.js-impor').addEventListener('change', function () {
                tr.classList.toggle('baris-mati', !this.checked);
                if (tr.querySelector('.js-jenis').value !== 'informasi') wajibPeriksa();
            });
        });

        var semua = document.getElementById('pilihSemua');
        semua.addEventListener('change', function () {
            document.querySelectorAll('.js-impor').forEach(function (c) {
                if (c.checked !== semua.checked) { c.checked = semua.checked; c.dispatchEvent(new Event('change')); }
            });
        });

        form.addEventListener('submit', function (e) {
            var periksa = e.submitter && e.submitter.name === 'periksa';
            if (!periksa && simpan.disabled) { e.preventDefault(); return; }
            if (!periksa) {
                simpan.disabled = true;
                simpan.textContent = 'Menyimpan…';
            }
        });
    })();
</script>
@endsection
