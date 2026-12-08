{{--
    Templat e-mel rasmi Kementerian Perpaduan Negara (gaya e-mel rasmi KPN).
    Guna: @extends('emails.layouts.kerajaan') dengan
      @section('tajuk')      : tajuk dokumen
      @section('penerima')   : blok nama / jawatan / bahagian (huruf tebal)
      @section('kandungan')  : isi bernombor
    Logo Jata Negara dibenamkan (embed) supaya dipaparkan tanpa bergantung pada URL pelayan.
--}}
@php
    $failLogo = public_path('asset/emel/jata-negara.png');
    $logo = isset($message) ? $message->embed($failLogo) : asset('asset/emel/jata-negara.png');
@endphp
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('tajuk')</title>
</head>
<body style="margin:0; padding:24px 20px; background-color:#ffffff; font-family:Arial, Helvetica, sans-serif; font-size:13px; line-height:1.6; color:#000000;">
<div style="max-width:760px;">

    {{-- Kepala: Jata Negara + kementerian --}}
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
        <tr>
            <td style="padding-right:12px; vertical-align:middle;">
                <img src="{{ $logo }}" width="64" alt="Jata Negara" style="display:block; width:64px; height:auto; border:0;">
            </td>
            <td style="vertical-align:middle; font-size:13px; line-height:1.4;">
                <strong>KEMENTERIAN PERPADUAN NEGARA</strong><br>
                <span style="font-size:12px;">Sistem Pegawai Bertugas</span>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 28px; font-weight:bold; font-style:italic;">ASSALAMUALAIKUM &amp; SALAM PERPADUAN</p>

    <p style="margin:0 0 24px;">
        <span style="background-color:#ffff00; font-weight:bold; font-style:italic; font-size:14px; padding:0 2px;">EMEL RASMI</span>
    </p>

    <div style="margin:0 0 28px; font-size:15px; font-weight:bold; line-height:1.5;">
        @yield('penerima')
    </div>

    @yield('kandungan')

    <p style="margin:28px 0 0;">Dimaklumkan juga bahawa sebagai pengguna Sistem Pegawai Bertugas, tuan/puan adalah bertanggungjawab melindungi kerahsiaan data/maklumat Rahsia Rasmi Kerajaan. Adalah diingatkan agar tuan/puan sentiasa peka dengan SEMUA peraturan, arahan keselamatan dan pekeliling semasa yang berkuatkuasa bagi pengendalian data/maklumat Rahsia Rasmi Kerajaan yang berkaitan.</p>

    <p style="margin:32px 0 0; font-weight:bold;">Sekian, Terima kasih.</p>

    <p style="margin:32px 0 0; font-family:'Times New Roman', Times, serif; font-weight:bold;">"MALAYSIA MADANI"</p>
    <p style="margin:12px 0 0; font-family:'Times New Roman', Times, serif; font-weight:bold;">"BERKHIDMAT UNTUK NEGARA"</p>

    <p style="margin:28px 0 0;">
        <strong>Pentadbir Sistem Pegawai Bertugas</strong><br>
        Kementerian Perpaduan Negara
    </p>

    <p style="margin:32px 0 0; padding-top:12px; border-top:1px solid #d1d5db; font-size:11px; color:#6b7280;">
        E-mel ini dijana secara automatik oleh Sistem Pegawai Bertugas. Sila jangan balas e-mel ini.
    </p>
</div>
</body>
</html>
