{{-- Satu siklus KRS: pengisian (mulai–selesai) lalu validasi & revisi sampai batas validasi. Disimpan sebagai Periode KRS di Kalender Akademik. --}}
<div class="col-md-4">
    <label for="tanggal_mulai_krs" class="form-label small fw-bold uppercase text-dark">Tanggal Mulai KRS</label>
    <input type="date" class="form-control rounded-0 font-monospace @error('tanggal_mulai_krs') is-invalid @enderror" id="tanggal_mulai_krs" name="tanggal_mulai_krs" value="{{ old('tanggal_mulai_krs', $mulai) }}" required>
    @error('tanggal_mulai_krs')<div class="invalid-feedback font-monospace small">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label for="tanggal_selesai_krs" class="form-label small fw-bold uppercase text-dark">Tanggal Selesai Pengisian</label>
    <input type="date" class="form-control rounded-0 font-monospace @error('tanggal_selesai_krs') is-invalid @enderror" id="tanggal_selesai_krs" name="tanggal_selesai_krs" value="{{ old('tanggal_selesai_krs', $selesai) }}" required>
    @error('tanggal_selesai_krs')<div class="invalid-feedback font-monospace small">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label for="batas_validasi" class="form-label small fw-bold uppercase text-dark">Batas Validasi &amp; Revisi</label>
    <input type="date" class="form-control rounded-0 font-monospace @error('batas_validasi') is-invalid @enderror" id="batas_validasi" name="batas_validasi" value="{{ old('batas_validasi', $batas) }}">
    @error('batas_validasi')<div class="invalid-feedback font-monospace small">{{ $message }}</div>@enderror
    <div class="form-text small" id="ketBatasValidasi">Kosongkan = {{ \App\Services\KalenderPengendali::TENGGANG_VALIDASI }} hari setelah pengisian ditutup.</div>
</div>
<script>
    (function () {
        var selesai = document.getElementById('tanggal_selesai_krs'), ket = document.getElementById('ketBatasValidasi'), batas = document.getElementById('batas_validasi');
        var hari = {{ \App\Services\KalenderPengendali::TENGGANG_VALIDASI }};
        function tulis() {
            if (batas.value || !selesai.value) { ket.textContent = 'Kosongkan = ' + hari + ' hari setelah pengisian ditutup.'; return; }
            var t = new Date(selesai.value + 'T00:00:00'); t.setDate(t.getDate() + hari);
            ket.textContent = 'Kosong: validasi & revisi sampai ' + t.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) + '.';
        }
        selesai.addEventListener('change', tulis); batas.addEventListener('input', tulis); tulis();
    })();
</script>
