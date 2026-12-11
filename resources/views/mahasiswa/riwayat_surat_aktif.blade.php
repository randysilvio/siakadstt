@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
@endpush

@section('content')
<div class="container-fluid px-4">

    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <div>
            <h3 class="fw-bold text-dark mb-0 uppercase">Riwayat Surat Aktif Kuliah</h3>
            <span class="text-muted small uppercase">Arsip nomor surat keterangan aktif yang sudah dicetak</span>
        </div>
        <a href="{{ route('admin.mahasiswa.index') }}" class="btn btn-sm btn-outline-dark rounded-0 px-3 uppercase fw-bold small">
            <i class="bi bi-arrow-left me-1"></i> Daftar Mahasiswa
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-0 border-start border-success border-4 h-100">
                <div class="card-body">
                    <div class="text-muted small uppercase fw-bold">Surat terbit tahun {{ $tahun }}</div>
                    <div class="fs-3 fw-bold">{{ $surats->total() }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-0 border-start border-primary border-4 h-100">
                <div class="card-body">
                    <div class="text-muted small uppercase fw-bold">Nomor berikutnya ({{ $tahun }})</div>
                    <div class="fs-3 fw-bold font-monospace">{{ $nomorBerikutnya }}/{{ $singkatanPt }}/AK/{{ $tahun }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 mb-4 bg-light">
        <div class="card-body p-4">
            <x-filter placeholder="Cari nomor surat, NIM, nama, keperluan, atau kode verifikasi" :hasil="$surats" class="mb-0">
                <x-filter.pilih name="tahun" label="Tahun" :pilihan="$tahunTersedia" :kosong="false" :bawaan="now()->format('Y')" />
            </x-filter>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-0 mb-5">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="bg-light text-dark small uppercase text-center fw-bold">
                        <tr>
                            <th style="width: 18%;">Nomor Surat</th>
                            <th class="text-start">Mahasiswa</th>
                            <th class="text-start">Keperluan</th>
                            <th style="width: 14%;">Semester</th>
                            <th style="width: 12%;">Tanggal Cetak</th>
                            <th style="width: 10%;">Dicetak Oleh</th>
                            <th style="width: 8%;">Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse ($surats as $surat)
                            @php $r = $surat->ringkasan; @endphp
                            <tr>
                                <td class="text-center font-monospace fw-bold">
                                    {{ $r['nomor_surat'] ?? '-' }}/{{ $singkatanPt }}/AK/{{ $surat->created_at->format('Y') }}
                                </td>
                                <td class="text-start">
                                    <div class="uppercase fw-bold">{{ optional($surat->mahasiswa)->nama_lengkap ?? '(data mahasiswa terhapus)' }}</div>
                                    <span class="text-muted font-monospace" style="font-size: 11px;">
                                        {{ optional($surat->mahasiswa)->nim ?? '-' }} · {{ optional(optional($surat->mahasiswa)->programStudi)->nama_prodi ?? '-' }}
                                    </span>
                                </td>
                                <td class="text-start">{{ $r['keperluan'] ?? '-' }}</td>
                                <td class="text-center">{{ $r['semester'] ?? '-' }}</td>
                                <td class="text-center font-monospace">{{ $surat->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-center">{{ optional($surat->penerbit)->name ?? '-' }}</td>
                                <td class="text-center">
                                    <a href="{{ route('verifikasi.dokumen', $surat->kode) }}" target="_blank" class="btn btn-sm btn-outline-dark rounded-0 py-1 px-2" title="{{ $surat->kode }}">
                                        <i class="bi bi-qr-code"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 uppercase fw-bold text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                    Belum ada surat aktif kuliah yang dicetak pada tahun {{ $tahun }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white border-top py-3 rounded-0">
            <div class="d-flex justify-content-center">
                {{ $surats->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
