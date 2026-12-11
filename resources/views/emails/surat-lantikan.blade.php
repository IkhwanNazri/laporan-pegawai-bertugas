@extends('emails.layouts.kerajaan')

@php
    $surat->loadMissing(['user.personel', 'user.bahagian']);
    $inden = 'margin:0; padding-left:36px;';
@endphp

@section('tajuk', 'Surat Lantikan ' . $namaPeranan)

@section('penerima')
    @include('emails.partials.penerima', ['penerima' => $surat->user])
@endsection

@section('kandungan')
    <p style="margin:0;">1. Dimaklumkan bahawa tuan/puan telah dilantik sebagai <strong>{{ $namaPeranan }}</strong>@if ($surat->user?->aras) bagi <strong>Aras {{ $surat->user->aras }}</strong>@endif.</p>

    <p style="margin:16px 0 0;">2. Surat lantikan tuan/puan dilampirkan bersama e-mel ini dan juga boleh dimuat turun melalui sistem.</p>

    <p style="margin:16px 0 0;">3. Tuan/puan dikehendaki <strong>menandatangani surat lantikan tersebut dan memuat naik semula</strong> sebagai pengesahan penerimaan lantikan melalui pautan berikut:</p>
    <p style="{{ $inden }}"><strong>Pautan :</strong> <a href="{{ $urlSistem }}" style="color:#1155cc;">{{ $urlSistem }}</a></p>
@endsection
