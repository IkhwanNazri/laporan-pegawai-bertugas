{{--
    Surat lantikan PKA / PPKJ (dijana dari TemplatSurat).
    $surat: hasil TemplatSurat::isi() ; $pdf: true untuk DomPDF (guna laluan fail logo)
--}}
@php
    $logo = ($pdf ?? false) ? public_path('asset/emel/jata-negara.png') : asset('asset/emel/jata-negara.png');
    $n = $surat['nilai'];
@endphp
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>{{ $surat['tajuk'] }}</title>
    <style>
        @page { margin: 2.2cm 2.4cm 2cm 2.4cm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11.5pt; line-height: 1.5; color: #000; margin: 0; }
        .kepala { text-align: center; }
        .kepala img { width: 70px; }
        .kepala .kem { font-weight: bold; font-size: 13pt; margin-top: 6px; letter-spacing: .5px; }
        .garis { border-top: 2px solid #000; border-bottom: 1px solid #000; height: 2px; margin: 10px 0 0; }
        .rujukan { margin-top: 14px; width: 100%; }
        .rujukan td { font-size: 11pt; }
        .penerima { margin-top: 20px; font-weight: bold; text-transform: uppercase; }
        .tajuk { margin-top: 16px; font-weight: bold; text-transform: uppercase; }
        p { margin: 10px 0 0; text-align: justify; }
        .tandatangan { margin-top: 44px; }
        .akuan { margin-top: 28px; padding-top: 12px; border-top: 1px dashed #000; page-break-inside: avoid; }
        .ruang-tt td { vertical-align: bottom; font-size: 11pt; }
        .ruang-tt .garisan { border-bottom: 1px solid #000; }
        @unless ($pdf ?? false)
        /* Pratonton dalam pelayar: kertas A4 di atas latar lembut (PDF tidak terjejas) */
        html { background: #EEEAF6; }
        body { padding: 28px 16px; }
        .kertas { box-sizing: border-box; max-width: 794px; min-height: 1123px; margin: 0 auto; padding: 2.2cm 2.4cm 2cm; background: #fff;
            border-radius: 6px; box-shadow: 0 1px 2px rgba(28,26,34,.06), 0 18px 40px -20px rgba(60,35,130,.35); }
        @media (max-width: 700px) { .kertas { padding: 28px 22px; min-height: 0; } }
        @endunless
    </style>
</head>
<body>
@unless ($pdf ?? false)<div class="kertas">@endunless
    <div class="kepala">
        <img src="{{ $logo }}" alt="Jata Negara">
        <div class="kem">KEMENTERIAN PERPADUAN NEGARA</div>
    </div>
    <div class="garis"></div>

    <table class="rujukan" cellpadding="0" cellspacing="0">
        <tr>
            <td></td>
            <td style="width: 46%;">
                <table cellpadding="0" cellspacing="0">
                    @if ($surat['no_rujukan'])
                        <tr><td style="padding-right:6px;">Ruj. Kami</td><td style="padding-right:6px;">:</td><td>{{ $surat['no_rujukan'] }}</td></tr>
                    @endif
                    <tr><td style="padding-right:6px;">Tarikh</td><td style="padding-right:6px;">:</td><td>{{ $n['tarikh'] }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="penerima">
        {{ $n['nama'] }}<br>
        {{ $n['jawatan'] }}@if ($n['gred'] && $n['gred'] !== 'Gred') ({{ $n['gred'] }})@endif<br>
        {{ $n['bahagian'] }}<br>
        Kementerian Perpaduan Negara
    </div>

    <p style="margin-top:18px;">Tuan/Puan,</p>

    <div class="tajuk">{{ $surat['tajuk'] }}</div>

    @foreach ($surat['perenggan'] as $i => $perenggan)
        {{-- Perenggan pertama tanpa nombor (pembuka), seterusnya bernombor 2, 3, ... --}}
        <p>@if ($i > 0){{ $i + 1 }}.&nbsp;&nbsp;&nbsp;@endif{{ $perenggan }}</p>
    @endforeach

    <p style="margin-top:16px;">Sekian, terima kasih.</p>
    <p style="margin-top:16px; font-weight:bold;">"MALAYSIA MADANI"</p>
    <p style="margin-top:2px; font-weight:bold;">"BERKHIDMAT UNTUK NEGARA"</p>
    <p style="margin-top:16px;">Saya yang menjalankan amanah,</p>

    <div class="tandatangan">
        <strong>({{ mb_strtoupper($surat['penandatangan_nama']) }})</strong><br>
        {{ $surat['penandatangan_jawatan'] }}<br>
        @if ($surat['penandatangan_bahagian']){{ $surat['penandatangan_bahagian'] }}<br>@endif
        Kementerian Perpaduan Negara
    </div>

    {{-- s.k. (salinan makluman), Demo SPB 9/12/2026 perkara 2c --}}
    @if (! empty($surat['salinan_kepada']))
        <table class="sk" cellpadding="0" cellspacing="0" style="margin-top:22px; font-size:10.5pt;">
            @foreach ($surat['salinan_kepada'] as $i => $penerima)
                <tr>
                    <td style="width:34px; vertical-align:top;">{{ $i === 0 ? 's.k.' : '' }}</td>
                    <td style="width:22px; vertical-align:top;">{{ count($surat['salinan_kepada']) > 1 ? ($i + 1) . '.' : '' }}</td>
                    <td style="vertical-align:top;">{{ $penerima }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @if ($surat['akuan_penerimaan'])
        <div class="akuan">
            <strong>AKUAN PENERIMAAN LANTIKAN</strong>
            <p>Saya, <strong>{{ $n['nama'] }}</strong> (No. K/P: {{ $n['no_kp'] }}) dengan ini menerima lantikan sebagai {{ $n['peranan'] }} ({{ $n['singkatan'] }}) dan akan melaksanakan tanggungjawab yang diamanahkan dengan sebaik-baiknya.</p>
            <table class="ruang-tt" style="width:100%; margin-top:34px;" cellpadding="0" cellspacing="0">
                <tr>
                    <td style="width:16%;">Tandatangan</td>
                    <td style="width:2%;">:</td>
                    <td class="garisan" style="width:34%;">@if (!empty($tandatangan))<span style="font-family:'Brush Script MT','Segoe Script',cursive; font-size:17pt; color:#1d3a8a;">{{ $tandatangan['nama'] }}</span><br><span style="font-size:8pt; color:#555;">Ditandatangani secara digital melalui Sistem Pegawai Bertugas</span>@else&nbsp;@endif</td>
                    <td style="width:8%;"></td>
                    <td style="width:9%;">Tarikh</td>
                    <td style="width:2%;">:</td>
                    <td class="garisan" style="width:29%;">@if (!empty($tandatangan)){{ $tandatangan['masa'] }}@else&nbsp;@endif</td>
                </tr>
            </table>
        </div>
    @endif
@unless ($pdf ?? false)</div>@endunless
</body>
</html>
