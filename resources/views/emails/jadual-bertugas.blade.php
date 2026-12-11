@extends('emails.layouts.kerajaan')

@php
    // Juga dipapar dalam peti masuk sistem (EmailController) tanpa pemboleh ubah Mailable
    $tempoh ??= \App\Mail\JadualBertugasMail::tempoh($jadual);
    $urlSistem ??= url('/user/jadual');
    $jadual->loadMissing(['pegawai.personel', 'pegawai.bahagian', 'pegawaiGanti', 'bahagian']);
    $bulan = \Carbon\Carbon::parse($jadual->tarikh_mula ?? $jadual->tarikh)->locale('ms')->translatedFormat('F Y');
    $p = 'margin:12px 0 0;';
    $senarai = 'margin:6px 0 0 0; padding:0;';
@endphp

@section('tajuk', 'Pemakluman Jadual Pegawai Bertugas Bulan ' . $bulan)

@section('rujukan')
    <tr><td style="padding-right:6px;">Ruj. Kami</td><td style="padding-right:6px;">:</td><td>KPN.BKP.PA.100-1/7/1 (3)</td></tr>
    <tr><td style="padding-right:6px;">Tarikh</td><td style="padding-right:6px;">:</td><td>{{ now()->locale('ms')->translatedFormat('j F Y') }}</td></tr>
@endsection

@section('penerima')
    @include('emails.partials.penerima', ['penerima' => $jadual->pegawai])
@endsection

@section('kandungan')
    <p style="margin:0;">Dengan hormatnya saya merujuk kepada perkara di atas.</p>

    <p style="{{ $p }}">2.&nbsp;&nbsp;Sukacita dimaklumkan bahawa tuan/puan telah dijadualkan sebagai Pegawai Bertugas secara penggiliran {{ $jadual->jenis === 'mingguan' ? 'mingguan' : 'harian' }} mengikut butiran seperti berikut:</p>

    @include('emails.partials.butiran-tugas', [
        'tambahan' => $jadual->pegawaiGanti ? ['Pegawai Pengganti' => e($jadual->pegawaiGanti->name)] : [],
    ])

    <p style="{{ $p }}">3.&nbsp;&nbsp;Sehubungan dengan itu, tuan/puan adalah diminta untuk mematuhi perkara-perkara berikut sebagaimana yang ditetapkan dalam Garis Panduan Pelaksanaan Sistem Pegawai Bertugas Kementerian Perpaduan Negara (Pindaan 2024):</p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="{{ $senarai }}">
        <tr><td valign="top" style="padding:2px 10px 2px 28px;">(i)</td><td style="padding:2px 0; text-align:justify;">hadir selewat-lewatnya jam 8.30 pagi dan menjadi pegawai terakhir meninggalkan pejabat;</td></tr>
        <tr><td valign="top" style="padding:2px 10px 2px 28px;">(ii)</td><td style="padding:2px 0; text-align:justify;">menunggu sehingga jam 6.10 petang sekiranya masih terdapat pegawai di pejabat;</td></tr>
        <tr><td valign="top" style="padding:2px 10px 2px 28px;">(iii)</td><td style="padding:2px 0; text-align:justify;">memastikan bilik dan pintu utama dikunci, lampu dan suis utama dipadamkan, pejabat dalam keadaan bersih dan dokumen terperingkat disimpan mengikut Arahan Keselamatan; dan</td></tr>
        <tr><td valign="top" style="padding:2px 10px 2px 28px;">(iv)</td><td style="padding:2px 0; text-align:justify;">melengkapkan Laporan Pegawai Bertugas melalui sistem pada hari bertugas atau selewat-lewatnya <strong>jam 9.00 pagi hari bekerja berikutnya</strong>.</td></tr>
    </table>

    <p style="{{ $p }}">4.&nbsp;&nbsp;Sekiranya tuan/puan bercuti atau tidak dapat bertugas pada tarikh tersebut, tuan/puan hendaklah mendapatkan pegawai pengganti dan memaklumkan kepada Pegawai Keselamatan Aras (PKA) bahagian. Pegawai pengganti boleh dipilih melalui menu <em>Jadual</em> dalam sistem.</p>

    <p style="{{ $p }}">5.&nbsp;&nbsp;Jadual dan borang laporan boleh dicapai melalui Sistem Pegawai Bertugas di pautan berikut:<br>
        <a href="{{ $urlSistem }}" style="color:#0000EE; text-decoration:underline;">{{ $urlSistem }}</a></p>

    <p style="{{ $p }}">6.&nbsp;&nbsp;Kerjasama dan perhatian tuan/puan terhadap perkara ini amatlah dihargai.</p>
@endsection

@section('penandatangan')
    <strong>Pegawai Keselamatan Aras</strong><br>
    {{ $jadual->bahagian?->nama_bahagian ?? 'Bahagian / Unit' }}<br>
    Kementerian Perpaduan Negara
@endsection
