@extends('emails.layouts.kerajaan')

@php
    $tempoh = \App\Mail\JadualBertugasMail::tempoh($jadual);
    $urlSistem ??= url('/user/jadual');
    $jadual->loadMissing(['pegawai', 'pegawaiGanti.personel', 'pegawaiGanti.bahagian', 'bahagian']);
    $p = 'margin:12px 0 0;';
@endphp

@section('tajuk', 'Pemakluman Pelantikan Sebagai Pegawai Pengganti Bertugas')

@section('rujukan')
    <tr><td style="padding-right:6px;">Ruj. Kami</td><td style="padding-right:6px;">:</td><td>KPN.BKP.PA.100-1/7/1 (3)</td></tr>
    <tr><td style="padding-right:6px;">Tarikh</td><td style="padding-right:6px;">:</td><td>{{ now()->locale('ms')->translatedFormat('j F Y') }}</td></tr>
@endsection

@section('penerima')
    @include('emails.partials.penerima', ['penerima' => $jadual->pegawaiGanti])
@endsection

@section('kandungan')
    <p style="margin:0;">Dengan hormatnya saya merujuk kepada perkara di atas.</p>

    <p style="{{ $p }}">2.&nbsp;&nbsp;Dimaklumkan bahawa tuan/puan telah dipilih sebagai Pegawai Pengganti Bertugas bagi menggantikan <strong>{{ $jadual->pegawai?->name ?? 'pegawai bertugas' }}</strong>{{ $dipilihOleh ? ' atas permohonan ' . $dipilihOleh : '' }} mengikut butiran seperti berikut:</p>

    @include('emails.partials.butiran-tugas', [
        'tambahan' => ['Pegawai Asal' => e($jadual->pegawai?->name ?? '-')],
    ])

    <p style="{{ $p }}">3.&nbsp;&nbsp;Sehubungan dengan itu, tuan/puan akan mengambil alih tugasan tersebut sepenuhnya termasuk melengkapkan Laporan Pegawai Bertugas melalui sistem pada hari bertugas atau selewat-lewatnya <strong>jam 9.00 pagi hari bekerja berikutnya</strong>, sebagaimana yang ditetapkan dalam Garis Panduan Pelaksanaan Sistem Pegawai Bertugas Kementerian Perpaduan Negara (Pindaan 2024).</p>

    <p style="{{ $p }}">4.&nbsp;&nbsp;Sekiranya tuan/puan juga tidak dapat bertugas pada tarikh tersebut, sila maklumkan dengan segera kepada pegawai berkenaan dan Pegawai Keselamatan Aras (PKA) bahagian.</p>

    <p style="{{ $p }}">5.&nbsp;&nbsp;Jadual dan borang laporan boleh dicapai melalui pautan berikut:<br>
        <a href="{{ $urlSistem }}" style="color:#0000EE; text-decoration:underline;">{{ $urlSistem }}</a></p>
@endsection

@section('penandatangan')
    <strong>Pegawai Keselamatan Aras</strong><br>
    {{ $jadual->bahagian?->nama_bahagian ?? 'Bahagian / Unit' }}<br>
    Kementerian Perpaduan Negara
@endsection
