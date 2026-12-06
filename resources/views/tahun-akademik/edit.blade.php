@extends('layouts.app')

@section('content')
@php $kendaliKrs = \App\Services\KalenderPengendali::pengendaliKrs($tahunAkademik); @endphp
<div class="container-fluid px-4">
    {{-- BAGIAN HEADER UTAMA --}}
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <div>
            <h3 class="fw-bold text-dark mb-0 uppercase">Edit Tahun Akademik</h3>
            <span class="text-muted small uppercase">Pembaruan Master Data Periode Perkuliahan & Rentang Waktu KRS</span>
        </div>
        <div>
            <a href="{{ route('admin.tahun-akademik.index') }}" class="btn btn-sm btn-outline-dark rounded-0 px-3 uppercase fw-bold small">
                Kembali
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 col-md-8 mx-auto mb-5">
        <div class="card-header bg-white py-3 border-bottom rounded-0 uppercase fw-bold small text-dark">
            Formulir Pembaruan Data Tahun Akademik
        </div>
        <div class="card-body p-4">
            <form action="{{ route('admin.tahun-akademik.update', $tahunAkademik->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="tahun" class="form-label small fw-bold uppercase text-dark">Tahun Akademik <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-0 font-monospace uppercase @error('tahun') is-invalid @enderror" id="tahun" name="tahun" value="{{ old('tahun', $tahunAkademik->tahun) }}" placeholder="CONTOH: 2025/2026" required>
                        @error('tahun')<div class="invalid-feedback font-monospace small">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="semester" class="form-label small fw-bold uppercase text-dark">Semester <span class="text-danger">*</span></label>
                        <select class="form-select rounded-0 uppercase @error('semester') is-invalid @enderror" id="semester" name="semester" required>
                            <option value="Ganjil" {{ old('semester', $tahunAkademik->semester) == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                            <option value="Genap" {{ old('semester', $tahunAkademik->semester) == 'Genap' ? 'selected' : '' }}>Genap</option>
                        </select>
                        @error('semester')<div class="invalid-feedback font-monospace small">{{ $message }}</div>@enderror
                    </div>
                </div>

                <h6 class="uppercase fw-bold small text-dark mb-3 border-bottom pb-2 mt-4">Jadwal KRS: Pengisian, Validasi &amp; Revisi</h6>
                <div class="row g-3 mb-4">
                    <div class="col-12"><div class="alert alert-secondary border-0 border-start border-dark border-4 rounded-0 small mb-0 py-2"><i class="bi bi-calendar-check me-1"></i>
                        @if($kendaliKrs)
                            Tanggal ini sama dengan agenda <a href="{{ route('admin.kalender.edit', $kendaliKrs) }}" class="fw-bold text-dark">Kalender Akademik: {{ $kendaliKrs->judul_kegiatan }}</a>. Mengubahnya di sini atau di kalender hasilnya sama.
                        @else
                            Saat disimpan, tanggal ini otomatis tercatat sebagai agenda <strong>Periode KRS</strong> di Kalender Akademik. Dosen Wali / Kaprodi memvalidasi sejak KRS dibuka sampai batas validasi.
                        @endif
                        <x-info-aturan kunci="kalender_pengendali" /></div></div>
                    @include('tahun-akademik._tanggal_krs', [
                        'mulai' => $tahunAkademik->tanggal_mulai_krs ? \Carbon\Carbon::parse($tahunAkademik->tanggal_mulai_krs)->format('Y-m-d') : '',
                        'selesai' => $tahunAkademik->tanggal_selesai_krs ? \Carbon\Carbon::parse($tahunAkademik->tanggal_selesai_krs)->format('Y-m-d') : '',
                        'batas' => $kendaliKrs?->batas_validasi?->format('Y-m-d') ?? '',
                    ])
                </div>

                <div class="d-flex justify-content-end pt-4 mt-4 border-top">
                    <a href="{{ route('admin.tahun-akademik.index') }}" class="btn btn-sm btn-outline-dark rounded-0 px-4 uppercase fw-bold small me-2">Batal</a>
                    <button type="submit" class="btn btn-sm btn-primary rounded-0 px-5 uppercase fw-bold small shadow-sm">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection