@extends('emails.layouts.kerajaan')

@php
    // Juga dipapar dalam peti masuk sistem (EmailController) tanpa pemboleh ubah Mailable
    $tempoh ??= \App\Mail\JadualBertugasMail::tempoh($jadual);
    $urlSistem ??= url('/user/jadual');
    $jadual->loadMissing(['pegawai.personel', 'pegawai.bahagian', 'pegawaiGanti', 'bahagian']);
    $inden = 'margin:0; padding-left:36px;';
@endphp

@section('tajuk', 'Jadual Pegawai Bertugas')

@section('penerima')
    @include('emails.partials.penerima', ['penerima' => $jadual->pegawai])
@endsection

@section('kandungan')
    <p style="margin:0;">1.Tuan/Puan telah dijadualkan sebagai Pegawai Bertugas ({{ $jadual->jenis === 'mingguan' ? 'penggiliran mingguan' : 'penggiliran harian' }}) seperti berikut:</p>
    <p style="{{ $inden }}"><strong>Tarikh :</strong> <strong><em>{{ $tempoh }}</em></strong></p>
    <p style="{{ $inden }}"><strong>Waktu :</strong> 8.30 pagi hingga 6.00 petang</p>
    <p style="{{ $inden }}"><strong>Bahagian / Unit :</strong> {{ $jadual->bahagian?->nama_bahagian ?? '-' }}</p>
    <p style="{{ $inden }}"><strong>Aras :</strong> {{ $jadual->aras }}</p>
    @if ($jadual->pegawaiGanti)
        <p style="{{ $inden }}"><strong>Pegawai Pengganti :</strong> {{ $jadual->pegawaiGanti->name }}</p>
    @endif

    <p style="margin:16px 0 0;">2.Jadual dan borang laporan boleh dicapai melalui pautan berikut:</p>
    <p style="{{ $inden }}"><strong>Pautan :</strong> <a href="{{ $urlSistem }}" style="color:#1155cc;">{{ $urlSistem }}</a></p>

    <p style="margin:24px 0 0; font-weight:bold; font-style:italic;">*jadual disediakan oleh Pegawai Keselamatan Aras (PKA) bahagian.</p>

    <p style="margin:28px 0 12px;">Dimaklumkan bahawa berikut adalah panduan yang perlu diberi perhatian:</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 0 36px; font-size:13px; line-height:1.6;">
        <tr><td valign="top" style="padding:0 8px 6px 0;">i.</td><td style="padding-bottom:6px;">Tuan/Puan hendaklah hadir selewat-lewatnya jam 8.30 pagi dan menjadi pegawai terakhir meninggalkan pejabat.</td></tr>
        <tr><td valign="top" style="padding:0 8px 6px 0;">ii.</td><td style="padding-bottom:6px;">Pastikan bilik dan pintu utama dikunci, lampu dan suis utama dipadamkan, pejabat bersih dan dokumen terperingkat disimpan mengikut Arahan Keselamatan.</td></tr>
    </table>

    <p style="margin:14px 0 14px 36px;">
        <span style="background-color:#ff0000; color:#000000; font-size:24px; font-weight:bold; font-style:italic; padding:0 4px;">*Mohon hantar laporan sebelum 9.00 pagi esok*</span>
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 0 36px; font-size:13px; line-height:1.6;">
        <tr><td valign="top" style="padding:0 8px 6px 0;">iii.</td><td style="padding-bottom:6px;">Laporan Pegawai Bertugas hendaklah dilengkapkan dalam sistem pada hari bertugas atau selewat-lewatnya jam 9.00 pagi hari bekerja berikutnya.</td></tr>
        <tr><td valign="top" style="padding:0 8px 6px 0;">iv.</td><td style="padding-bottom:6px;">Sekiranya tuan/puan bercuti atau tidak dapat hadir, tuan/puan hendaklah mendapatkan pegawai pengganti dan memaklumkan kepada PKA bahagian.</td></tr>
    </table>
@endsection
