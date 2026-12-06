@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 mt-3 gap-3">
        <div>
            <h3 class="fw-bold text-dark mb-0 uppercase">Data Tracer Study Alumni</h3>
            <span class="text-muted small uppercase">Rekapitulasi Pelacakan Lulusan</span>
        </div>
        <div>
            <a href="{{ route('admin.tracer.cetak', request()->query()) }}" target="_blank" class="btn btn-sm btn-dark rounded-0 px-4 py-2 uppercase fw-bold small">
                Cetak Laporan PDF
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 bg-white h-100">
                <div class="card-body p-3">
                    <span class="text-muted small font-monospace uppercase fw-bold d-block">RESPONDEN</span>
                    <h3 class="fw-bold font-monospace text-dark mb-0 mt-1">{{ $totalResponden }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 bg-white h-100">
                <div class="card-body p-3">
                    <span class="text-muted small font-monospace uppercase fw-bold d-block">RATA-RATA WAKTU TUNGGU <x-info-aturan kunci="tracer" /></span>
                    <h3 class="fw-bold font-monospace text-dark mb-0 mt-1">{{ $rataWaktuTunggu }} <small class="fs-6">BLN</small></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 bg-white h-100">
                <div class="card-body p-3">
                    <span class="text-muted small font-monospace uppercase fw-bold d-block">KESESUAIAN BIDANG <x-info-aturan kunci="tracer" /></span>
                    <h3 class="fw-bold font-monospace text-dark mb-0 mt-1">{{ $persenSesuai }}%</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 bg-white h-100">
                <div class="card-body p-3">
                    <span class="text-muted small font-monospace uppercase fw-bold d-block">LULUSAN BEKERJA</span>
                    <h3 class="fw-bold font-monospace text-dark mb-0 mt-1">{{ $persenBekerja }}%</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 mb-4 bg-light">
        <div class="card-body p-4">
            <x-filter placeholder="Cari nama, NIM, instansi/gereja, atau jabatan" :hasil="$tracers" class="mb-0">
                <x-filter.pilih name="program_studi_id" label="Program studi" :pilihan="$prodis->pluck('nama_prodi', 'id')" />
                <x-filter.pilih name="tahun_lulus" label="Tahun lulus" :pilihan="collect($tahunLulusList)->filter()->values()" />
            </x-filter>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 mb-5">
        <div class="card-header bg-dark text-white rounded-0 py-3 uppercase fw-bold small">
            Daftar Responden Alumni
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0 small">
                    <thead class="bg-light text-dark uppercase text-center fw-bold">
                        <tr>
                            <th style="width: 5%;">NO</th>
                            <th class="text-start" style="width: 22%;">ALUMNI</th>
                            <th style="width: 10%;">TAHUN LULUS</th>
                            <th style="width: 16%;">STATUS</th>
                            <th class="text-start" style="width: 22%;">INSTANSI / GEREJA</th>
                            <th style="width: 12%;">WAKTU TUNGGU</th>
                            <th style="width: 13%;">KESESUAIAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tracers as $index => $item)
                            <tr>
                                <td class="text-center font-monospace fw-bold text-muted">{{ $tracers->firstItem() + $index }}</td>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark uppercase">{{ $item->mahasiswa->nama_lengkap ?? '-' }}</div>
                                    <span class="text-muted font-monospace" style="font-size: 10px;">{{ $item->mahasiswa->nim ?? '-' }} | {{ optional(optional($item->mahasiswa)->programStudi)->nama_prodi ?? '-' }}</span>
                                </td>
                                <td class="text-center font-monospace fw-bold">{{ $item->tahun_lulus }}</td>
                                <td class="text-center uppercase fw-bold">{{ $item->status_pekerjaan }}</td>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark uppercase">{{ $item->nama_instansi_gereja ?? '-' }}</div>
                                    <span class="text-muted font-monospace" style="font-size: 10px;">{{ $item->jabatan_pekerjaan ?? '-' }}</span>
                                </td>
                                <td class="text-center font-monospace fw-bold">{{ $item->waktu_tunggu_bulan }} BLN</td>
                                <td class="text-center font-monospace uppercase">{{ strtoupper($item->kesesuaian_bidang) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted uppercase fw-bold">Belum ada data responden.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if(\App\Support\DaftarCerdas::perluNavigasi($tracers))
            <div class="card-footer bg-white border-top py-3 rounded-0">
                <div class="d-flex justify-content-center">{{ $tracers->links() }}</div>
            </div>
        @endif
    </div>
</div>
@endsection