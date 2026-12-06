@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <div>
            <h3 class="mb-0 text-dark fw-bold uppercase">Manajemen Kalender Akademik</h3>
            <span class="text-muted small uppercase">Pengaturan Agenda & Jadwal Kegiatan Institusi</span>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('kalender.halaman') }}" class="btn btn-outline-dark rounded-0 px-3 fw-bold uppercase small">
                Lihat Kalender
            </a>
            <a href="{{ route('admin.kalender.impor.form') }}" class="btn btn-outline-dark rounded-0 px-3 fw-bold uppercase small">
                Impor
            </a>
            <a href="{{ route('admin.kalender.create') }}" class="btn btn-primary rounded-0 px-3 fw-bold uppercase small">
                Tambah Agenda
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success border-0 bg-success text-white py-2 px-3 rounded-0 mb-4 small shadow-sm">
            {{ session('success') }}
        </div>
    @endif
    @if (session('warning'))
        <div class="alert alert-warning border border-warning py-2 px-3 rounded-0 mb-4 small shadow-sm">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('warning') }}
        </div>
    @endif

    {{-- Statistik & Pencarian --}}
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-0 bg-dark text-white">
                <div class="card-body p-4 d-flex align-items-center">
                    <div>
                        <h6 class="fw-bold mb-1 uppercase small opacity-75">Total Agenda Terdaftar</h6>
                        <h3 class="fw-bold mb-0 font-monospace text-uppercase">{{ $kegiatans->total() }} Kegiatan</h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-filter placeholder="Cari judul atau keterangan agenda" :hasil="$kegiatans">
        <x-filter.pilih name="jenis" label="Jenis" :pilihan="\App\Services\KalenderPengendali::JENIS" />
        <x-filter.pilih name="waktu" label="Waktu" :pilihan="['berjalan' => 'Sedang berjalan', 'akan_datang' => 'Akan datang', 'selesai' => 'Sudah selesai']" />
        <x-filter.pilih name="tahun_akademik_id" label="Semester" :pilihan="$tahunAkademiks->mapWithKeys(fn ($t) => [$t->id => $t->tahun . ' ' . $t->semester])" />
    </x-filter>

    <div class="card border-0 shadow-sm rounded-0 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light border-bottom text-uppercase">
                        <tr>
                            <th class="ps-4 py-3 text-muted small" style="width: 50px;">NO</th>
                            <th class="text-muted small">IDENTITAS KEGIATAN</th>
                            <th class="text-muted small">WAKTU PELAKSANAAN</th>
                            <th class="text-muted small">TARGET PESERTA</th>
                            <th class="text-end text-muted small pe-4" style="width: 150px;">MANAJEMEN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kegiatans as $kegiatan)
                            <tr>
                                <td class="ps-4 font-monospace text-muted">{{ $loop->iteration + ($kegiatans->currentPage() - 1) * $kegiatans->perPage() }}</td>
                                <td>
                                    <div class="fw-bold text-dark uppercase small">{{ $kegiatan->judul_kegiatan }}</div>
                                    @if(\App\Services\KalenderPengendali::pengendali($kegiatan))
                                        @php $st = \App\Services\KalenderPengendali::status($kegiatan); @endphp
                                        <div class="mt-1 d-flex flex-wrap gap-1">
                                            <span class="badge rounded-0 bg-dark font-monospace" style="font-size: 9px;"><i class="bi bi-gear-fill me-1"></i>{{ strtoupper(\App\Services\KalenderPengendali::JENIS[$kegiatan->jenis] ?? $kegiatan->jenis) }}</span>
                                            @if(\App\Services\KalenderPengendali::masaValidasiBerjalan($kegiatan))
                                                <span class="badge rounded-0 font-monospace bg-info text-dark" style="font-size: 9px;">MASA VALIDASI &amp; REVISI</span>
                                            @else
                                                <span class="badge rounded-0 font-monospace {{ $st === 'berlangsung' ? 'bg-success' : ($st === 'akan_datang' ? 'bg-warning text-dark' : 'bg-secondary') }}" style="font-size: 9px;">{{ ['berlangsung' => 'BERLANGSUNG', 'akan_datang' => 'AKAN DATANG', 'selesai' => 'SELESAI'][$st] }}</span>
                                            @endif
                                            @if($kegiatan->tahunAkademik)<span class="badge rounded-0 bg-light text-dark border font-monospace" style="font-size: 9px;">{{ $kegiatan->tahunAkademik->nama_semester }}</span>@endif
                                            @if($kegiatan->pmbPeriod)<span class="badge rounded-0 bg-light text-dark border font-monospace" style="font-size: 9px;">{{ $kegiatan->pmbPeriod->nama_gelombang }}</span>@endif
                                        </div>
                                    @endif
                                    <div class="text-muted small text-truncate" style="max-width: 300px;">{{ $kegiatan->deskripsi ?? '-' }}</div>
                                </td>
                                <td>
                                    <div class="font-monospace small text-dark fw-bold">
                                        {{ $kegiatan->tanggal_mulai->translatedFormat('d/m/Y') }} 
                                        @if(!$kegiatan->tanggal_mulai->eq($kegiatan->tanggal_selesai))
                                            - {{ $kegiatan->tanggal_selesai->translatedFormat('d/m/Y') }}
                                        @endif
                                    </div>
                                    @if($kegiatan->jenis === 'krs')
                                        <div class="text-muted" style="font-size: 11px;">Validasi &amp; revisi s.d. {{ \App\Services\KalenderPengendali::batasValidasi($kegiatan)->translatedFormat('d/m/Y') }}</div>
                                    @endif
                                </td>
                                <td>
                                    @foreach($kegiatan->roles as $role)
                                        <span class="badge bg-light text-dark border rounded-0 font-normal uppercase" style="font-size: 0.6rem;">{{ $role->name }}</span>
                                    @endforeach
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group">
                                        <a href="{{ route('admin.kalender.edit', $kegiatan->id) }}" class="btn btn-sm btn-light border rounded-0 px-3 uppercase small fw-bold">Ubah</a>
                                        <form action="{{ route('admin.kalender.destroy', $kegiatan->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Konfirmasi hapus agenda?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger rounded-0 px-2 uppercase small fw-bold">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-5 text-muted small uppercase">Belum terdapat data agenda pada basis data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if(\App\Support\DaftarCerdas::perluNavigasi($kegiatans))
            <div class="card-footer bg-white border-top py-3">
                {{ $kegiatans->links() }}
            </div>
        @endif
    </div>
</div>
@endsection