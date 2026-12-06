{{--
    Filter pilihan standar untuk <x-filter>. :pilihan berupa [nilai => label] atau daftar nilai biasa.
    Opsi pertama "Semua {label}" mengosongkan filter (kecuali :kosong="false", mis. bulan/tahun yang selalu terisi;
    nilai awalnya diambil dari :bawaan). Pilihan langsung diterapkan (tanpa tombol).
--}}
@props([
    'name',
    'label',
    'pilihan' => [],
    'semua' => null,
    'kosong' => true,
    'bawaan' => null,
])
@php
    $daftar = collect($pilihan);
    if ($daftar->isNotEmpty() && array_is_list($daftar->all()) && !is_array($daftar->first())) {
        $daftar = $daftar->mapWithKeys(fn ($v) => [$v => $v]);
    }
    $terpilih = (string) request($name, $bawaan ?? '');
    $disorot = request()->filled($name);
@endphp
<div {{ $attributes->merge(['class' => 'col-6 col-md-auto']) }}>
    <select name="{{ $name }}" class="form-select rounded-0 {{ $disorot ? 'border-dark fw-semibold' : ($kosong ? 'text-muted' : '') }}" aria-label="{{ $label }}" title="{{ $label }}">
        @if ($kosong)
            <option value="">{{ $semua ?? 'Semua ' . mb_strtolower($label) }}</option>
        @endif
        @foreach ($daftar as $nilai => $teks)
            <option value="{{ $nilai }}" @selected($terpilih === (string) $nilai)>{{ $teks }}</option>
        @endforeach
    </select>
</div>
