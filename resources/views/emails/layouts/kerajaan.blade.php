{{--
    Templat e-mel rasmi Kementerian Perpaduan Negara (format surat kerajaan).
    Guna: @extends('emails.layouts.kerajaan') dengan
      @section('tajuk')         : perkara (huruf besar, tebal)
      @section('rujukan')       : (pilihan) Ruj. Kami & Tarikh di kanan atas
      @section('penerima')      : blok nama / jawatan / bahagian
      @section('kandungan')     : isi surat (perenggan bernombor)
      @section('penandatangan') : (pilihan) blok penandatangan; lalai Pentadbir Sistem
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
<body style="margin:0; padding:24px 16px; background-color:#ffffff; font-family:Arial, Helvetica, sans-serif; font-size:14px; line-height:1.6; color:#000000;">
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:720px; margin:0 auto;">
    {{-- Kepala surat --}}
    <tr>
        <td align="center" style="padding-bottom:10px;">
            <img src="{{ $logo }}" width="72" alt="Jata Negara" style="display:block; width:72px; height:auto; border:0; margin:0 auto;">
            <p style="margin:8px 0 0; font-size:15px; font-weight:bold; letter-spacing:.5px;">KEMENTERIAN PERPADUAN NEGARA</p>
            <p style="margin:2px 0 0; font-size:12px;">Sistem Pegawai Bertugas</p>
        </td>
    </tr>
    <tr><td style="border-top:2px solid #000000; font-size:0; line-height:0; height:1px;">&nbsp;</td></tr>
    <tr><td style="border-top:1px solid #000000; font-size:0; line-height:0; height:3px;">&nbsp;</td></tr>

    {{-- Rujukan & tarikh --}}
    @hasSection('rujukan')
        <tr>
            <td align="right" style="padding-top:14px;">
                <table role="presentation" cellpadding="0" cellspacing="0" style="font-size:13px;">
                    @yield('rujukan')
                </table>
            </td>
        </tr>
    @endif

    <tr>
        <td style="padding-top:22px;">
            {{-- Penerima --}}
            <div style="font-weight:bold; text-transform:uppercase; line-height:1.5;">
                @yield('penerima')
            </div>

            <p style="margin:22px 0 0;">Tuan/Puan,</p>

            {{-- Perkara --}}
            <p style="margin:18px 0 0; font-weight:bold; text-transform:uppercase;">@yield('tajuk')</p>

            <div style="margin-top:14px; text-align:justify;">
                @yield('kandungan')
            </div>

            <p style="margin:22px 0 0;">Sekian, terima kasih.</p>

            <p style="margin:22px 0 0; font-weight:bold;">"MALAYSIA MADANI"</p>
            <p style="margin:4px 0 0; font-weight:bold;">"BERKHIDMAT UNTUK NEGARA"</p>

            <p style="margin:22px 0 0;">Saya yang menjalankan amanah,</p>

            <div style="margin-top:36px; line-height:1.5;">
                @hasSection('penandatangan')
                    @yield('penandatangan')
                @else
                    <strong>Pentadbir Sistem Pegawai Bertugas</strong><br>
                    Kementerian Perpaduan Negara
                @endif
            </div>
        </td>
    </tr>

    {{-- Kaki --}}
    <tr>
        <td style="padding-top:32px;">
            <p style="margin:0; padding-top:10px; border-top:1px solid #9ca3af; font-size:11px; line-height:1.5; color:#4b5563;">
                E-mel ini dijana secara automatik oleh Sistem Pegawai Bertugas. Sila jangan balas e-mel ini.
                Pengguna sistem adalah bertanggungjawab melindungi kerahsiaan data/maklumat Rahsia Rasmi Kerajaan
                dan hendaklah mematuhi Arahan Keselamatan serta pekeliling semasa yang berkuat kuasa.
            </p>
        </td>
    </tr>
</table>
</body>
</html>
