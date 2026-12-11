@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
@endpush

@section('content')
<div class="container-fluid px-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4 mt-3">
        <div>
            <h3 class="fw-bold text-dark mb-0 uppercase">Daftar Mahasiswa</h3>
            <span class="text-muted small uppercase">Rekapitulasi & Master Data Mahasiswa Aktif</span>
        </div>
        <div>
            <a href="{{ route('admin.mahasiswa.riwayat-surat-aktif') }}" class="btn btn-sm btn-outline-success rounded-0 px-3 uppercase fw-bold small me-2">
                <i class="bi bi-journal-text me-1"></i> Riwayat Surat Aktif
            </a>
            <a href="{{ route('admin.mahasiswa.create') }}" class="btn btn-sm btn-primary rounded-0 px-4 uppercase fw-bold small me-2">
                <i class="bi bi-plus-lg me-1"></i> Tambah Baru
            </a>
            <div class="btn-group rounded-0">
                <button type="button" class="btn btn-sm btn-dark rounded-0 px-3 uppercase fw-bold small dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor/Impor
                </button>
                <ul class="dropdown-menu rounded-0">
                    <li>
                        <a class="dropdown-item uppercase small fw-bold" href="{{ route('admin.mahasiswa.cetak-aktif', request()->query()) }}" target="_blank">
                            <i class="bi bi-printer text-dark me-2"></i> Cetak PDF Mahasiswa Aktif
                        </a>
                    </li>
                    <li><a class="dropdown-item uppercase small fw-bold" href="{{ route('admin.mahasiswa.export', request()->query()) }}"><i class="bi bi-file-excel text-success me-2"></i> Ekspor Semua ke Excel</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item uppercase small fw-bold" href="#" data-bs-toggle="modal" data-bs-target="#importModal"><i class="bi bi-upload text-primary me-2"></i> Impor dari Excel / CSV</a></li>
                </ul>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border rounded-0 shadow-sm small fw-bold uppercase" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close rounded-0" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show border rounded-0 shadow-sm small fw-bold uppercase" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close rounded-0" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border rounded-0 shadow-sm small fw-bold uppercase" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> PERHATIAN:
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close rounded-0" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-0 border-top border-dark border-4 mb-4 bg-light">
        <div class="card-body p-4">
            <x-filter placeholder="Cari nama, NIM, NIK, atau email" :hasil="$mahasiswas" class="mb-0">
                <x-filter.pilih name="program_studi_id" label="Program studi" :pilihan="$program_studis->pluck('nama_prodi', 'id')" />
                <x-filter.pilih name="angkatan" label="Angkatan" :pilihan="collect($angkatans)->filter()->values()" />
                <x-filter.pilih name="status" label="Status" :pilihan="['Aktif', 'Cuti', 'Lulus', 'Keluar', 'DO']" />
            </x-filter>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-0 mb-5">
        <div class="card-header bg-dark text-white rounded-0 py-3 uppercase fw-bold small">
            Daftar Rekapitulasi Sistem
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="bg-light text-dark small uppercase text-center fw-bold">
                        <tr>
                            <th style="width: 15%;">NIM</th>
                            <th class="text-start">NAMA LENGKAP</th>
                            <th class="text-start" style="width: 25%;">PROGRAM STUDI</th>
                            <th style="width: 10%;">ANGKATAN</th>
                            <th style="width: 10%;">STATUS</th>
                            <th style="width: 15%;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @forelse ($mahasiswas as $mahasiswa)
                            <tr>
                                <td class="text-center font-monospace fw-bold text-dark">{{ $mahasiswa->nim }}</td>
                                <td class="text-start">
                                    <div class="uppercase fw-bold text-dark">{{ $mahasiswa->nama_lengkap }}</div>
                                    <span class="text-muted font-monospace" style="font-size: 11px;">{{ $mahasiswa->user->email ?? '-' }}</span>
                                </td>
                                <td class="text-start uppercase fw-bold text-muted">{{ optional($mahasiswa->programStudi)->nama_prodi ?? '-' }}</td>
                                <td class="text-center font-monospace">{{ $mahasiswa->tahun_masuk ?? '-' }}</td>
                                <td class="text-center">
                                    @php
                                        $badgeClass = match($mahasiswa->status_mahasiswa) {
                                            'Aktif' => 'bg-success text-white',
                                            'Cuti' => 'bg-warning text-dark',
                                            'Lulus' => 'bg-info text-dark',
                                            'Keluar' => 'bg-danger text-white',
                                            'DO' => 'bg-danger text-white',
                                            default => 'bg-secondary text-white'
                                        };
                                    @endphp
                                    <span class="badge {{ $badgeClass }} rounded-0 uppercase fw-bold" style="font-size: 10px;">{{ $mahasiswa->status_mahasiswa }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group rounded-0" role="group">
                                        {{-- [PEMBARUAN] Tombol memanggil Modal Input Data Surat --}}
                                        @if($mahasiswa->status_mahasiswa === 'Aktif')
                                            <button type="button" class="btn btn-sm btn-outline-success rounded-0 py-1 px-2" title="Cetak Surat Aktif Kuliah" data-bs-toggle="modal" data-bs-target="#cetakSuratModal-{{ $mahasiswa->id }}">
                                                <i class="bi bi-printer"></i>
                                            </button>
                                        @endif

                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-0 py-1 px-2" title="Cetak KRS"
                                                data-bs-toggle="modal" data-bs-target="#cetakKrsModal"
                                                data-url="{{ route('admin.mahasiswa.cetak-krs', $mahasiswa->id) }}"
                                                data-nama="{{ $mahasiswa->nim }} — {{ $mahasiswa->nama_lengkap }}">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </button>

                                        <a href="{{ route('admin.mahasiswa.edit', $mahasiswa->id) }}" class="btn btn-sm btn-outline-dark rounded-0 py-1 px-2" title="Edit">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <form action="{{ route('admin.mahasiswa.destroy', $mahasiswa->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-0 py-1 px-2" onclick="return confirm('Hapus mahasiswa ini?')" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 uppercase fw-bold text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                    Data tidak ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white border-top py-3 rounded-0">
            <div class="d-flex justify-content-center">
                {{ $mahasiswas->appends(request()->query())->links() }}
            </div>
        </div>
    </div>

    {{-- Modal Import Siku --}}
    <div class="modal fade" id="importModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog rounded-0">
            <div class="modal-content rounded-0 border-dark border-2">
                <div class="modal-header bg-dark text-white rounded-0">
                    <h6 class="modal-title uppercase fw-bold small">Impor Data Mahasiswa</h6>
                    <button type="button" class="btn-close btn-close-white rounded-0" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('admin.mahasiswa.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <p class="small text-muted mb-3">Gunakan template resmi untuk menghindari error import.</p>
                        <a href="{{ route('admin.mahasiswa.import.template') }}" class="btn btn-outline-dark rounded-0 btn-sm mb-4 w-100 uppercase fw-bold small py-2">
                            <i class="bi bi-download me-1"></i> Unduh Template Excel
                        </a>
                        <div class="mb-3">
                            <label for="file" class="form-label uppercase fw-bold small text-dark">Upload File Excel / CSV</label>
                            <input class="form-control rounded-0" type="file" name="file" id="file" accept=".xlsx,.xls,.csv" required>
                        </div>
                    </div>
                    <div class="modal-footer bg-light rounded-0">
                        <button type="button" class="btn btn-sm btn-outline-dark rounded-0 px-4 uppercase fw-bold small" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary rounded-0 px-4 uppercase fw-bold small shadow-sm">Mulai Impor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- [TAMBAHAN] Loop Modal Cetak Surat Aktif per Mahasiswa --}}
    @foreach ($mahasiswas as $mahasiswa)
        @if($mahasiswa->status_mahasiswa === 'Aktif')
            <div class="modal fade" id="cetakSuratModal-{{ $mahasiswa->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog rounded-0">
                    <div class="modal-content rounded-0 border-dark border-2">
                        <div class="modal-header bg-dark text-white rounded-0">
                            <h6 class="modal-title uppercase fw-bold small">Keterangan Surat - {{ $mahasiswa->nama_lengkap }}</h6>
                            <button type="button" class="btn-close btn-close-white rounded-0" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="{{ route('admin.mahasiswa.cetak-surat-aktif', $mahasiswa->id) }}" method="GET" target="_blank">
                            <div class="modal-body p-4">
                                <div class="mb-3">
                                    <label class="form-label uppercase fw-bold small text-dark">Nomor Indeks Surat</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control rounded-0 font-monospace" name="nomor_surat" value="{{ $nomorSuratBerikutnya }}" placeholder="Cth: 015" maxlength="30" required>
                                        <span class="input-group-text rounded-0 bg-light small fw-bold font-monospace">/STT-GPI/AK/{{ \Carbon\Carbon::now()->format('Y') }}</span>
                                    </div>
                                    <div class="form-text small">
                                        Terisi otomatis dengan nomor berikutnya. Nomor yang sudah dipakai mahasiswa lain tahun ini akan ditolak.
                                        <a href="{{ route('admin.mahasiswa.riwayat-surat-aktif') }}" target="_blank">Lihat nomor yang sudah keluar</a>.
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label uppercase fw-bold small text-dark">Tujuan / Keperluan Surat</label>
                                    <textarea class="form-control rounded-0" name="keperluan" rows="3" placeholder="Contoh: Persyaratan administrasi pencairan beasiswa pemerintah daerah..." required></textarea>
                                </div>
                            </div>
                            <div class="modal-footer bg-light rounded-0">
                                <button type="button" class="btn btn-sm btn-outline-dark rounded-0 px-4 uppercase fw-bold small" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-sm btn-success rounded-0 px-4 uppercase fw-bold small shadow-sm">
                                    <i class="bi bi-printer me-1"></i> Cetak Dokumen
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endforeach

    {{-- Modal Cetak KRS (satu modal untuk semua baris; aksi form diisi dari tombol) --}}
    <div class="modal fade" id="cetakKrsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog rounded-0">
            <div class="modal-content rounded-0 border-dark border-2">
                <div class="modal-header bg-dark text-white rounded-0">
                    <h6 class="modal-title uppercase fw-bold small">Cetak KRS — <span data-krs-nama></span></h6>
                    <button type="button" class="btn-close btn-close-white rounded-0" data-bs-dismiss="modal"></button>
                </div>
                <form method="GET" target="_blank" data-krs-form>
                    <div class="modal-body p-4">
                        <label class="form-label uppercase fw-bold small text-dark">Tahun Akademik</label>
                        <select name="tahun_akademik_id" class="form-select rounded-0" required>
                            @foreach ($tahunAkademiks as $ta)
                                <option value="{{ $ta->id }}" @selected($ta->is_active)>{{ $ta->nama_semester }}{{ $ta->is_active ? ' (aktif)' : '' }}</option>
                            @endforeach
                        </select>
                        <div class="form-text small">Hanya KRS yang sudah disetujui Dosen Wali / Kaprodi yang dapat dicetak.</div>
                    </div>
                    <div class="modal-footer bg-light rounded-0">
                        <button type="button" class="btn btn-sm btn-outline-dark rounded-0 px-4 uppercase fw-bold small" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary rounded-0 px-4 uppercase fw-bold small shadow-sm">
                            <i class="bi bi-printer me-1"></i> Cetak KRS
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    document.getElementById('cetakKrsModal')?.addEventListener('show.bs.modal', function (e) {
        const tombol = e.relatedTarget;
        if (!tombol) return;
        this.querySelector('[data-krs-form]').action = tombol.dataset.url;
        this.querySelector('[data-krs-nama]').textContent = tombol.dataset.nama;
    });
</script>
@endpush