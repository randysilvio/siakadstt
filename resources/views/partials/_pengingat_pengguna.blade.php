{{--
    Pengingat pengguna: baris tipis di atas konten, hanya berisi hal yang perlu ditindaklanjuti pengguna ini
    (App\Services\PengingatPengguna). Tidak tampil di halaman yang menjadi tujuan tautannya sendiri.
    "Sembunyikan" menyembunyikannya sampai besok, atau sampai isinya berubah.
--}}
@php
    $daftarPengingat = collect(app(\App\Services\PengingatPengguna::class)->untuk(Auth::user()))
        ->reject(fn ($b) => $b['tautan'] && rtrim(strtok($b['tautan'], '?'), '/') === rtrim(url()->current(), '/'))
        ->values();
    $sidikPengingat = substr(md5($daftarPengingat->toJson()), 0, 12);
@endphp
@if ($daftarPengingat->isNotEmpty())
    <style>
        .pengingat-pengguna { position: relative; }
        .pengingat-pengguna .pp-butir { background: var(--bs-body-bg, #fff); border: 1px solid var(--bs-border-color); border-left: 3px solid var(--bs-secondary-border-subtle, #c4c8cc); color: var(--bs-secondary-color, #6c757d); font-size: 13px; }
        .pengingat-pengguna .pp-butir.pp-perhatian { border-left-color: #e0a800; color: var(--bs-body-color); }
        .pengingat-pengguna .pp-butir.pp-perhatian .bi { color: #b98900; }
        .pengingat-pengguna .pp-aksi { white-space: nowrap; font-weight: 600; color: var(--bs-body-color); text-decoration: none; }
        .pengingat-pengguna .pp-aksi:hover { text-decoration: underline; }
        .pengingat-pengguna .pp-tutup { font-size: 11px; color: var(--bs-secondary-color, #6c757d); background: none; border: 0; padding: 0; }
        .pengingat-pengguna .pp-tutup:hover { color: var(--bs-body-color); text-decoration: underline; }
    </style>
    <div class="pengingat-pengguna px-4 mb-2" data-pengingat="{{ $sidikPengingat }}" role="status" aria-label="Pengingat untuk Anda">
        <div class="d-flex flex-column gap-1">
            @foreach ($daftarPengingat as $b)
                <div class="pp-butir pp-{{ $b['tingkat'] }} d-flex align-items-center gap-2 px-3 py-2">
                    <i class="bi {{ $b['ikon'] }}" aria-hidden="true"></i>
                    <span class="flex-grow-1">{{ $b['teks'] }}</span>
                    @if ($b['tautan'])
                        <a href="{{ $b['tautan'] }}" class="pp-aksi">{{ $b['aksi'] ?? 'Buka' }} <i class="bi bi-arrow-right-short"></i></a>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="text-end mt-1">
            <button type="button" class="pp-tutup" data-pengingat-tutup>Sembunyikan sampai besok</button>
        </div>
    </div>
    <script>
        (function () {
            var el = document.querySelector('[data-pengingat="{{ $sidikPengingat }}"]');
            var kunci = 'siakad-pengingat-tutup', hariIni = new Date().toISOString().slice(0, 10);
            try {
                var simpan = JSON.parse(localStorage.getItem(kunci) || '{}');
                if (simpan.sidik === el.dataset.pengingat && simpan.tanggal === hariIni) el.remove();
            } catch (e) {}
            var tombol = el && el.querySelector('[data-pengingat-tutup]');
            if (tombol) tombol.addEventListener('click', function () {
                try { localStorage.setItem(kunci, JSON.stringify({ sidik: el.dataset.pengingat, tanggal: hariIni })); } catch (e) {}
                el.remove();
            });
        })();
    </script>
@endif
