{{-- Jadual butiran tugas: format jadual surat rasmi (garisan hitam) --}}
@php
    $baris = ['Tarikh' => e($tempoh)]
        + ['Masa Bertugas' => ' 6.30 petang']
        + ['Jenis Penggiliran' => $jadual->jenis === 'mingguan' ? 'Mingguan (Lampiran B)' : 'Harian (Lampiran A)']
        + ['Bahagian / Unit' => e($jadual->bahagian?->nama_bahagian ?? '-')]
        + ['Aras' => e($jadual->aras)]
        + ($tambahan ?? []);
    $sel = 'border:1px solid #000000; padding:6px 10px; vertical-align:top; font-size:13px;';
@endphp
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse; margin:10px 0 0;">
    @foreach ($baris as $label => $nilai)
        <tr>
            <td style="{{ $sel }} width:34%; font-weight:bold; background-color:#f2f2f2;">{{ $label }}</td>
            <td style="{{ $sel }}">{!! $nilai !!}</td>
        </tr>
    @endforeach
</table>
