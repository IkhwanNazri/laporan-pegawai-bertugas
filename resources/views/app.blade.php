<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    <script>try{if(localStorage.getItem('tema')==='gelap')document.documentElement.classList.add('dark')}catch(e){}</script>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" href="{{ asset('asset/logo.PNG') }}">

    <title inertia>Laporan Pegawai Bertugas</title>


    {{-- Fonts --}}

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&display=swap"
        rel="stylesheet"
    >

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&family=Anton&display=swap"
        rel="stylesheet"
    >


    {{-- SweetAlert --}}

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


    {{-- Vite --}}

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    @inertiaHead

</head>


<body class="font-sans antialiased text-gray-900 bg-gray-100">

    @inertia

</body>

</html>
