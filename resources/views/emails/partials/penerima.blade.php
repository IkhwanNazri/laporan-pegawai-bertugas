{{-- Blok penerima: NAMA / JAWATAN (GRED) / BAHAGIAN, dari rekod pegawai --}}
@php
    $rekod = $penerima?->personel;
    $jawatan = trim(($rekod?->jawatan ?? '') . ($rekod?->gred ? ' (' . $rekod->gred . ')' : ''));
    $bahagianPenerima = $penerima?->bahagian?->nama_bahagian ?? $rekod?->bahagian?->nama_bahagian;
@endphp
{{ mb_strtoupper($penerima?->name ?? 'Tuan/Puan') }}<br>
@if ($jawatan)
    {{ mb_strtoupper($jawatan) }}<br>
@endif
@if ($bahagianPenerima)
    {{ mb_strtoupper($bahagianPenerima) }}
@endif
