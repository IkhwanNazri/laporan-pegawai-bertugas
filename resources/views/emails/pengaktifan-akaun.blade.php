@extends('emails.layouts.kerajaan')

@php
    $inden = 'margin:0; padding-left:36px;';
    $failIkon = public_path('asset/emel/ikon-salin.png');
    $ikonSalin = isset($message) ? $message->embed($failIkon) : asset('asset/emel/ikon-salin.png');
@endphp

@section('tajuk', $kataLaluan ? 'Pengaktifan Akaun Sistem Pegawai Bertugas' : 'Set Semula Kata Laluan Sistem Pegawai Bertugas')

@section('penerima')
    @include('emails.partials.penerima', ['penerima' => $user])
@endsection

@section('kandungan')
    @if ($kataLaluan)
        <p style="margin:0;">1.Untuk log masuk Sistem Pegawai Bertugas, No. Kad Pengenalan dan kata laluan seperti berikut:</p>

        {{-- Kad maklumat log masuk --}}
        <table role="presentation" cellpadding="0" cellspacing="0" width="100%"
            style="max-width:480px; margin:14px 0 0 36px; background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px;">
            <tr>
                <td style="padding:18px 20px 0;">
                    <p style="margin:0; font-size:11px; font-weight:bold; letter-spacing:0.6px; color:#64748b; text-transform:uppercase;">No. Kad Pengenalan</p>
                    <p style="margin:4px 0 0; font-size:15px; font-weight:bold; color:#0f172a;">{{ $noIcSorok }}</p>
                </td>
            </tr>
            <tr>
                <td style="padding:16px 20px 0;">
                    <p style="margin:0; font-size:11px; font-weight:bold; letter-spacing:0.6px; color:#64748b; text-transform:uppercase;">Kata Laluan Sementara</p>
                    {{-- Kata laluan + ikon salin. Aplikasi e-mel tidak membenarkan butang salin terus,
                         jadi ikon membuka halaman sistem yang mempunyai butang Salin sebenar. --}}
                    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:6px 0 0; background-color:#ffffff; border:1px dashed #94a3b8; border-radius:8px;">
                        <tr>
                            <td style="padding:10px 14px; font-family:'Courier New', Courier, monospace; font-size:22px; font-weight:bold; color:#1e3a8a;">{{ $kataLaluan }}</td>
                            @if ($pautanSalin)
                                <td width="44" align="right" style="padding:6px 6px 6px 0;">
                                    <a href="{{ $pautanSalin }}" target="_blank" title="Salin kata laluan"
                                        style="display:inline-block; width:40px; height:40px; line-height:40px; text-align:center; background-color:#1e3a8a; border-radius:8px; text-decoration:none;">
                                        <img src="{{ $ikonSalin }}" width="22" height="22" alt="Salin" style="display:inline-block; vertical-align:middle; border:0;">
                                    </a>
                                </td>
                            @endif
                        </tr>
                    </table>
                    <p style="margin:6px 0 0; font-size:11px; color:#64748b;">Tekan ikon salin untuk menyalin kata laluan. No. Kad Pengenalan akan diisi secara automatik di halaman log masuk.</p>
                </td>
            </tr>
            <tr><td style="height:20px; font-size:0; line-height:0;">&nbsp;</td></tr>
        </table>

        <p style="margin:16px 0 0;">2.Halaman log masuk Sistem Pegawai Bertugas:</p>
        <p style="{{ $inden }}"><strong>Pautan :</strong> <a href="{{ $urlLogin }}" style="color:#1155cc;">{{ $urlLogin }}</a></p>

        <p style="margin:24px 0 0; font-weight:bold; font-style:italic;">*akaun diaktifkan atas permohonan pengguna melalui halaman log masuk sistem.</p>

        <p style="margin:28px 0 12px;">Dimaklumkan bahawa berikut adalah panduan yang perlu diberi perhatian:</p>
        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 0 36px; font-size:13px; line-height:1.6;">
            <tr><td valign="top" style="padding:0 8px 6px 0;">i.</td><td style="padding-bottom:6px;">Kata laluan ini dijana oleh sistem dan sah selama {{ $hari }} hari sehingga <strong>{{ $tamat }}</strong>.</td></tr>
            <tr><td valign="top" style="padding:0 8px 6px 0;">ii.</td><td style="padding-bottom:6px;">Tuan/Puan hendaklah menukar kata laluan ini kepada kata laluan sendiri melalui halaman <em>Profil</em> untuk pertama kali mengakses Sistem Pegawai Bertugas.</td></tr>
        </table>

        <p style="margin:14px 0 14px 36px;">
            <span style="background-color:#ff0000; color:#000000; font-size:24px; font-weight:bold; font-style:italic; padding:0 4px;">*Mohon tukar kata laluan selepas log masuk*</span>
        </p>

        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 0 36px; font-size:13px; line-height:1.6;">
            <tr><td valign="top" style="padding:0 8px 6px 0;">iii.</td><td style="padding-bottom:6px;">Kata laluan ini tidak boleh dikongsi dengan mana-mana pihak. Sekiranya tuan/puan tidak membuat permohonan ini, sila maklumkan kepada Pentadbir sistem dengan segera.</td></tr>
        </table>
    @else
        <p style="margin:0;">1.Permohonan untuk menetapkan semula kata laluan Sistem Pegawai Bertugas telah diterima bagi akaun berikut:</p>
        <p style="{{ $inden }}"><strong>No. Kad Pengenalan :</strong> {{ $noIcSorok }}</p>

        <p style="margin:16px 0 0;">2.Untuk menetapkan kata laluan baharu, sila klik butang berikut:</p>
        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:12px 0 0 36px;">
            <tr>
                <td style="background-color:#1e3a8a; border-radius:8px;">
                    <a href="{{ $pautan }}" target="_blank"
                        style="display:inline-block; padding:12px 28px; font-size:14px; font-weight:bold; color:#ffffff; text-decoration:none;">Tetapkan Kata Laluan Baharu &rarr;</a>
                </td>
            </tr>
        </table>

        <p style="margin:28px 0 12px;">Dimaklumkan bahawa berikut adalah panduan yang perlu diberi perhatian:</p>
        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 0 36px; font-size:13px; line-height:1.6;">
            <tr><td valign="top" style="padding:0 8px 6px 0;">i.</td><td style="padding-bottom:6px;">Pautan ini sah selama <strong>{{ $minit }} minit</strong> dan hanya boleh digunakan sekali.</td></tr>
            <tr><td valign="top" style="padding:0 8px 6px 0;">ii.</td><td style="padding-bottom:6px;">Kata laluan semasa tuan/puan kekal sah sehingga kata laluan baharu ditetapkan.</td></tr>
            <tr><td valign="top" style="padding:0 8px 6px 0;">iii.</td><td style="padding-bottom:6px;">Sekiranya tuan/puan tidak membuat permohonan ini, sila abaikan e-mel ini dan maklumkan kepada Pentadbir sistem.</td></tr>
        </table>
    @endif
@endsection
