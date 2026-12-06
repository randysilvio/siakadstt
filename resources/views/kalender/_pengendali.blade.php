{{-- Jenis acara: informasi biasa, atau PENGENDALI yang otomatis membuka/menutup fitur sistem (App\Services\KalenderPengendali) --}}
@php
    $jenisDipilih = old('jenis', optional($kalender ?? null)->jenis ?? 'informasi');
    $taDipilih = old('tahun_akademik_id', optional($kalender ?? null)->tahun_akademik_id);
    $pmbDipilih = old('pmb_period_id', optional($kalender ?? null)->pmb_period_id);
    $batasDipilih = old('batas_validasi', optional(optional($kalender ?? null)->batas_validasi)->format('Y-m-d'));
    $tenggang = \App\Services\KalenderPengendali::TENGGANG_VALIDASI;
@endphp
<div class="mb-4 p-3 border border-dark bg-light">
    <label for="jenis" class="form-label small fw-bold uppercase">Jenis Acara <x-info-aturan kunci="kalender_pengendali" /></label>
    <select name="jenis" id="jenis" class="form-select rounded-0 @error('jenis') is-invalid @enderror">
        @foreach(\App\Services\KalenderPengendali::JENIS as $kunci => $label)
            <option value="{{ $kunci }}" @selected($jenisDipilih === $kunci)>{{ $label }}</option>
        @endforeach
    </select>
    @error('jenis')<div class="invalid-feedback small">{{ $message }}</div>@enderror

    <div class="row g-3 mt-1" id="kendaliTa">
        <div class="col-md-8">
            <label for="tahun_akademik_id" class="form-label small fw-bold uppercase">Tahun Akademik yang dikendalikan</label>
            <select name="tahun_akademik_id" id="tahun_akademik_id" class="form-select rounded-0 @error('tahun_akademik_id') is-invalid @enderror">
                <option value="">— pilih —</option>
                @foreach($tahunAkademiks as $ta)
                    <option value="{{ $ta->id }}" @selected((string) $taDipilih === (string) $ta->id)>{{ $ta->nama_semester }}{{ $ta->is_active ? ' (aktif)' : '' }}</option>
                @endforeach
            </select>
            @error('tahun_akademik_id')<div class="invalid-feedback small">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="row g-3 mt-1" id="kendaliBatas">
        <div class="col-md-8">
            <label for="batas_validasi" class="form-label small fw-bold uppercase">Batas validasi &amp; revisi KRS</label>
            <input type="date" name="batas_validasi" id="batas_validasi" value="{{ $batasDipilih }}" class="form-control rounded-0 font-monospace @error('batas_validasi') is-invalid @enderror">
            @error('batas_validasi')<div class="invalid-feedback small">{{ $message }}</div>@enderror
            <div class="form-text small" id="ketBatas"></div>
        </div>
    </div>
    <div class="row g-3 mt-1" id="kendaliPmb">
        <div class="col-md-8">
            <label for="pmb_period_id" class="form-label small fw-bold uppercase">Gelombang PMB yang dikendalikan</label>
            <select name="pmb_period_id" id="pmb_period_id" class="form-select rounded-0 @error('pmb_period_id') is-invalid @enderror">
                <option value="">— pilih —</option>
                @foreach($pmbPeriods as $p)
                    <option value="{{ $p->id }}" @selected((string) $pmbDipilih === (string) $p->id)>{{ $p->nama_gelombang }} ({{ $p->tahun_pmb }})</option>
                @endforeach
            </select>
            @error('pmb_period_id')<div class="invalid-feedback small">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="small text-muted mt-2" id="kendaliKet"></div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var TENGGANG = {{ $tenggang }};
        var ket = {
            informasi: 'Hanya tampil di kalender & mengirim pemberitahuan. Tidak mengubah perilaku sistem.',
            krs: 'Satu siklus KRS. Tanggal mulai–selesai = masa PENGISIAN oleh mahasiswa (tanggal selesai ikut dihitung sampai 23.59 WIT). Sejak KRS dibuka sampai batas validasi, Dosen Wali / Kaprodi memvalidasi, dan mahasiswa yang KRS-nya ditolak tetap bisa merevisi walau pengisian sudah ditutup. Admin selalu bisa. Saklar tutup darurat di Pengaturan tetap menang.',
            edom: 'Sesi Evaluasi Dosen (EDOM) dibuat/diperbarui otomatis dan aktif di rentang ini. Sebaiknya berakhir sama dengan atau sesudah periode input nilai ditutup, karena kewajiban isi EDOM sebelum melihat KHS hanya berlaku selama EDOM berjalan.',
            input_nilai: 'Dosen hanya bisa menyimpan nilai di rentang ini; setelah lewat, nilai terkunci. Admin tetap bisa; perpanjangan cukup geser tanggal selesai.',
            pmb: 'Pendaftaran gelombang PMB terpilih dibuka & ditutup otomatis sesuai tanggal ini.'
        };
        var pilih = document.getElementById('jenis');
        var batas = document.getElementById('batas_validasi');
        var selesai = document.querySelector('[name="tanggal_selesai"]');
        function tulisBatas() {
            var el = document.getElementById('ketBatas');
            if (batas.value) { el.textContent = 'Validasi & revisi ditutup ' + new Date(batas.value + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) + ', 23.59 WIT.'; return; }
            if (!selesai || !selesai.value) { el.textContent = 'Kosongkan = ' + TENGGANG + ' hari setelah pengisian ditutup.'; return; }
            var t = new Date(selesai.value + 'T00:00:00'); t.setDate(t.getDate() + TENGGANG);
            el.textContent = 'Kosong: validasi & revisi sampai ' + t.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) + ' (' + TENGGANG + ' hari setelah pengisian ditutup).';
        }
        function atur() {
            var j = pilih.value;
            document.getElementById('kendaliTa').style.display = ['krs', 'edom', 'input_nilai'].indexOf(j) >= 0 ? '' : 'none';
            document.getElementById('kendaliBatas').style.display = j === 'krs' ? '' : 'none';
            document.getElementById('kendaliPmb').style.display = j === 'pmb' ? '' : 'none';
            document.getElementById('kendaliKet').textContent = ket[j] || '';
            tulisBatas();
        }
        pilih.addEventListener('change', atur);
        batas.addEventListener('input', tulisBatas);
        if (selesai) selesai.addEventListener('change', tulisBatas);
        atur();
    });
</script>
