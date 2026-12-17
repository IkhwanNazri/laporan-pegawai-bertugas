{{--
    Borang Laporan Bertugas (mobile) — 3 langkah: Maklumat Asas → Soalan → Pengesahan.
    Ikut design Figma "Laporan Bertugas · Aliran 3 langkah".
    Soalan sama seperti borang desktop (Bahagian A + Ulasan + Bahagian B).
    Dihantar ke route user.laporan.store.
--}}
@php

    // Senarai semak Bahagian A — sama dengan resources/js/Pages/Laporan/senaraiSemak.js
    $senaraiSemak = [
        '1' => ['Semua pegawai telah meninggalkan pejabat pada jam 6.00 petang.', null],
        '2' => ['Pegawai-pegawai bekerja lebih masa (selepas jam 6.00 petang)', null],
        '3' => ['Pintu-pintu bilik yang berkaitan telah ditutup/dikunci:', ['(i) Pintu kecemasan (rintangan api)', '(ii) Pintu bilik pegawai', '(iii) Bilik-bilik lain (stor/ fail dll)']],
        '4' => ['Suis elektrik di ruang gunasama telah dimatikan:', ['(i) Lampu-lampu gunasama', '(ii) Mesin fotostat/ mesin pejabat']],
        '5' => ['Workstation (ruang kerja) pegawai:', ['(i) Suis komputer dimatikan', '(ii) Dokumen/ fail terperingkat tidak berada di atas meja']],
        '6' => ['Bilik mesyuarat/ perbincangan:', ['(i) Semua suis elektrik dimatikan', '(ii) Peralatan makan/ minum dikemaskan selepas mesyuarat']],
        '7' => ['Bilik pantry:', ['(i) Paip air telah ditutup', '(ii) Suis peralatan elektrik telah dimatikan']],
    ];

    // Ratakan: setiap sub-perkara jadi satu soalan
    $soalan = [];
    foreach ($senaraiSemak as $bil => [$perkara, $sub]) {
        if (! $sub) {
            $soalan[] = ['kunci' => "$bil", 'label' => "$bil", 'induk' => null, 'teks' => $perkara, 'name' => "[$bil]"];
            continue;
        }
        foreach ($sub as $i => $s) {
            preg_match('/^\((\w+)\)\s*(.*)$/', $s, $m);
            $soalan[] = ['kunci' => "$bil.$i", 'label' => "$bil(" . ($m[1] ?? $i + 1) . ")", 'induk' => $perkara, 'teks' => $m[2] ?? $s, 'name' => "[$bil][$i]"];
        }
    }

    // Pulihkan input lama jika validasi gagal
    $jawapanLama = [];
    $catatanLama = [];
    foreach ($soalan as $s) {
        $jawapanLama[$s['kunci']] = data_get(old('status', []), $s['kunci']) ?? '';
        $catatanLama[$s['kunci']] = data_get(old('catatan', []), $s['kunci']) ?? '';
    }

    $user = Auth::user();

    // Setiap entri = satu slot laporan (jadual + hari). Mingguan: satu slot bagi setiap hari bekerja.
    $senaraiJadual = $jaduals->map(fn ($j) => [
        'id' => $j->slot,
        'jadual_id' => $j->id,
        'tarikh_laporan' => $j->tarikh_laporan,
        'tarikh' => \Carbon\Carbon::parse($j->tarikh_laporan)->locale('ms')->translatedFormat('l, j F Y')
            . ($j->jenis === 'mingguan' ? ' (mingguan)' : ''),
        'pendek' => \Carbon\Carbon::parse($j->tarikh_laporan)->locale('ms')->translatedFormat('D, j M Y'),
        'lokasi' => trim('Aras ' . ($j->aras ?? '-') . ' · ' . ($j->bahagian->nama_bahagian ?? 'Ibu Pejabat KPN, Putrajaya')),
        'kod' => $j->bahagian->kod_bahagian ?? '',
        'bahagian_id' => $j->bahagian_id,
    ])->values();

    $muatAwal = [
        'soalan' => $soalan,
        'jaduals' => $senaraiJadual,
        'jadualId' => old('jadual_id') ? old('jadual_id') . '|' . old('tarikh_laporan') : $dipilih?->slot,
        'jawapan' => $jawapanLama,
        'catatan' => $catatanLama,
        'ulasan' => old('ulasan', ''),
        'catatanTambahan' => old('catatan_tambahan', ''),
        'pegawaiTerakhir' => old('nama_pegawai_terakhir', ''),
        'pegawais' => $pegawais,
        'langkah' => $errors->any() ? 3 : 1,
    ];
@endphp
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1c56c0">
    <link rel="icon" type="image/png" href="{{ asset('asset/logo.PNG') }}">
    <title>Laporan Pegawai Bertugas</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Dancing+Script:wght@600;700&display=swap" rel="stylesheet">

    <script>
        window.laporanMobile = () => ({
            ...@json($muatAwal),
            indeks: 0,
            pilihan: [
                { nilai: '/', tajuk: 'Ya', huraian: 'Ya, telah diperiksa dan dalam keadaan baik.' },
                { nilai: 'X', tajuk: 'Tidak', huraian: 'Terdapat isu atau perkara tidak selamat.' },
            ],
            menghantar: false,
            senaraiBuka: false,
            catatanBuka: false,

            init() {
                this.$watch('langkah', () => window.scrollTo({ top: 0, behavior: 'smooth' }))
                this.$watch('indeks', () => { window.scrollTo({ top: 0, behavior: 'smooth' }); this.catatanBuka = false })
                // Tukar tarikh (jadual lain bahagian) -> kosongkan pengganti yang tidak lagi dalam senarai
                this.$watch('jadualId', () => {
                    if (!this.penggantiBahagian.some((p) => p.name === this.pegawaiTerakhir)) this.pegawaiTerakhir = ''
                })
            },

            get jadual() { return this.jaduals.find((j) => String(j.id) === String(this.jadualId)) ?? null },
            get jumlahSoalan() { return this.soalan.length },
            get skrinAkhir() { return this.indeks === this.jumlahSoalan },
            get semasa() { return this.soalan[this.indeks] ?? null },
            // Pegawai terakhir / pengganti: bahagian yang sama dengan jadual dipilih
            get penggantiBahagian() {
                return this.jadual ? this.pegawais.filter((p) => String(p.bahagian_id) === String(this.jadual.bahagian_id)) : []
            },
            get bilangan() {
                const nilai = Object.values(this.jawapan)
                return { ya: nilai.filter((v) => v === '/').length, tidak: nilai.filter((v) => v === 'X').length, tiada: nilai.filter((v) => v === '-').length }
            },
            get senaraiTidak() { return this.soalan.filter((s) => this.jawapan[s.kunci] === 'X') },
            get bolehTeruskan() { return this.skrinAkhir || !!this.jawapan[this.semasa?.kunci] },

            pilih(nilai) {
                const k = this.semasa.kunci
                this.jawapan[k] = this.jawapan[k] === nilai ? '' : nilai
            },
            seterusnya() {
                if (this.langkah === 1) { if (this.jadual) this.langkah = 2; return }
                if (!this.bolehTeruskan) return
                if (this.skrinAkhir) this.langkah = 3
                else this.indeks++
            },
            sebelumnya() {
                if (this.langkah === 3) { this.langkah = 2; this.indeks = this.jumlahSoalan; return }
                if (this.indeks === 0) this.langkah = 1
                else this.indeks--
            },
            ubah() { this.langkah = 2; this.indeks = 0 },
            lompat(i) { this.indeks = i; this.senaraiBuka = false },
            get perluCatatan() { return this.catatanBuka || this.jawapan[this.semasa?.kunci] === 'X' || !!this.catatan[this.semasa?.kunci] },
        })
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
        /* Latar gambar KPN — bangunan di kanan, tona biru di kiri untuk teks */
        .latar-kpn {
            background-color: #1c56c0;
            background-image:
                linear-gradient(to right, rgba(18, 66, 168, 0.78), rgba(30, 96, 210, 0.35) 55%, rgba(30, 96, 210, 0.05)),
                linear-gradient(to bottom, rgba(16, 52, 130, 0.35), transparent 45%),
                url('{{ asset('asset/kpn.png') }}');
            background-size: auto, auto, cover;
            background-position: center, center, 72% bottom;
        }
        /* Langit sahaja — kepala langkah 2 & 3 */
        .latar-kpn-langit {
            background-color: #1c56c0;
            background-image:
                linear-gradient(to bottom, rgba(16, 58, 150, 0.55), rgba(40, 110, 220, 0.2)),
                url('{{ asset('asset/kpn.png') }}');
            background-size: auto, cover;
            background-position: center, center 15%;
        }
        .fon-skrip { font-family: 'Dancing Script', cursive; }
        .pt-selamat { padding-top: max(env(safe-area-inset-top), 16px); }
        .pb-selamat { padding-bottom: max(env(safe-area-inset-bottom), 16px); }
    </style>
</head>
<body class="bg-[#f4f8fe] text-[#0e1e3b] antialiased font-jakarta">

{{-- Gelombang latar (dipakai semula) --}}
@php
    $gelombang = '<svg viewBox="0 0 393 90" preserveAspectRatio="none" class="absolute inset-0 w-full h-full" aria-hidden="true">
        <path d="M0 40 C 70 14, 150 20, 220 40 S 340 62, 393 30 L393 90 L0 90 Z" fill="#ffffff" fill-opacity="0.35"/>
        <path d="M0 58 C 90 36, 170 44, 250 58 S 360 70, 393 52 L393 90 L0 90 Z" fill="#f4f8fe"/>
    </svg>';
    $butangUtama = 'flex items-center justify-center gap-2.5 bg-gradient-to-r from-[#1565ee] to-[#3a8dff] text-white font-semibold text-[17px] tracking-[-0.01em] drop-shadow-[0_8px_9px_rgba(26,107,240,0.35)] transition active:scale-[0.98] disabled:opacity-50 disabled:active:scale-100';

    $hantarLaporan = " flex items-center justify-center gap-2.5 bg-gradient-to-r from-green-500 to-green-800 text-white font-semibold text-[17px] tracking-[-0.01em] drop-shadow-[0_8px_9px_rgba(26,107,240,0.35)] transition active:scale-[0.98] disabled:opacity-50 disabled:active:scale-100";
@endphp

<div x-data="laporanMobile()" class="relative mx-auto min-h-[100dvh] w-full max-w-md overflow-x-hidden bg-[#f4f8fe]">

    {{-- ===================== BERJAYA DIHANTAR ===================== --}}
    @if (session('success'))
        <section class="relative min-h-[100dvh] flex flex-col pb-28">
            <div class="absolute inset-x-0 top-0 h-[300px] latar-kpn"></div>
            <div class="absolute inset-x-0 top-[220px] h-[90px]">{!! $gelombang !!}</div>

            <div class="relative flex-1 flex flex-col items-center px-6 pt-selamat">
                <div class="mt-16 relative grid place-items-center size-[106px] rounded-full bg-white/25">
                    <div class="grid place-items-center size-[68px] rounded-full bg-gradient-to-r from-[#1565ee] to-[#3a8dff] shadow-[0_0_20px_rgba(26,107,240,0.45)]">
                        <svg class="size-9 text-white" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </div>
                </div>
                <h1 class="mt-28 text-[28px] font-bold tracking-[-0.02em] text-center">Laporan Dihantar</h1>
                <p class="mt-2 text-[15px] text-[#5a6a85] text-center leading-[22px]">{{ session('success') }}</p>
            </div>

            <div class="relative px-5 pb-selamat space-y-3">
                @if ($jaduals->isNotEmpty())
                    <a href="{{ route('user.laporan.mobile') }}" class="{{ $butangUtama }} h-[54px] rounded-[27px]">Isi Laporan Seterusnya</a>
                @endif
                <a href="{{ route('dashboard') }}" class="flex items-center justify-center h-[50px] rounded-2xl bg-white font-semibold text-[16px] shadow-[0_6px_16px_rgba(27,58,107,0.08)]">Kembali ke Utama</a>
            </div>

            @include('partials.mobile-bottom-nav', ['aktif' => 'laporan'])
        </section>

    {{-- ===================== TIADA JADUAL ===================== --}}
    @elseif ($jaduals->isEmpty())
        <section class="relative min-h-[100dvh] flex flex-col pb-28">
            <div class="absolute inset-x-0 top-0 h-[300px] latar-kpn"></div>
            <div class="absolute inset-x-0 top-[220px] h-[90px]">{!! $gelombang !!}</div>
            <div class="relative px-8 pt-selamat">
                <h1 class="mt-10 text-[44px] leading-[46px] font-bold tracking-[-0.025em] text-white">Laporan<br>Bertugas</h1>
            </div>
            <div class="relative mx-4 mt-24 rounded-3xl bg-white p-6 text-center shadow-[0_10px_30px_rgba(27,58,107,0.08)]">
                <div class="mx-auto grid place-items-center size-[54px] rounded-full bg-[#eaf2ff] text-[#1a6bf0]">
                    <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <h2 class="mt-4 text-[18px] font-bold">Tiada jadual untuk dilaporkan</h2>
                <p class="mt-1 text-[13px] leading-[19px] text-[#5a6a85]">Semua jadual bertugas anda telah dilaporkan, atau anda belum ditugaskan.</p>
                <a href="{{ route('dashboard') }}" class="mt-5 {{ $butangUtama }} h-[50px] rounded-2xl">Kembali ke Utama</a>
            </div>

            @include('partials.mobile-bottom-nav', ['aktif' => 'laporan'])
        </section>

    @else
    <form action="{{ route('user.laporan.store') }}" method="POST" @submit="menghantar = true">
        @csrf
        <input type="hidden" name="dari_mobile" value="1">
        <input type="hidden" name="jadual_id" :value="jadual?.jadual_id">
        <input type="hidden" name="tarikh_laporan" :value="jadual?.tarikh_laporan">
        @foreach ($soalan as $s)
            <input type="hidden" name="status{{ $s['name'] }}" :value="jawapan['{{ $s['kunci'] }}']">
            <input type="hidden" name="catatan{{ $s['name'] }}" :value="catatan['{{ $s['kunci'] }}']">
        @endforeach

        {{-- ===================== LANGKAH 1 · MAKLUMAT ASAS ===================== --}}
        <section x-show="langkah === 1" x-cloak class="relative min-h-[100dvh] flex flex-col pb-28">
            <div class="absolute inset-x-0 top-0 h-[472px] latar-kpn"></div>
            <div class="absolute inset-x-0 top-[383px] h-[90px]">{!! $gelombang !!}</div>

            <div class="relative px-8 pt-selamat">

                {{-- Logo kementerian (kiri) + butang Utama (kanan) --}}
                <div class="flex items-center gap-2">
                    <img src="{{ asset('asset/logo.PNG') }}" alt="Kementerian Perpaduan Negara" class="h-10 w-auto drop-shadow-[0_4px_12px_rgba(16,52,130,0.18)]">
                    <span class="bg-white text-white">.</span>
                    <span class="text-[15px] font-semibold leading-[1.1] text-white">
                        Kementerian<br>Perpaduan Negara
                    </span>
                    <a href="{{ route('dashboard') }}" class="text-white"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6 text-white items-end ">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg></a>

                </div>
                <div class="inline-flex text-white ">
                    </div>
                <h1 class="mt-3 text-[44px] leading-[46px] font-bold tracking-[-0.025em] text-white">Laporan Pegawai<br>Bertugas</h1>
                <p class="mt-3.5 max-w-[240px] text-[15px] leading-[21px] text-white/95">Sila lengkapkan maklumat berikut untuk meneruskan.</p>
            </div>

            {{-- Penunjuk langkah --}}
            <div class="relative mt-10 h-[68px]">
                <div class="absolute left-[16%] right-[16%] top-[19px] h-[3px] bg-white/70"></div>
                <div class="absolute inset-x-0 top-0 grid grid-cols-3">
                    @foreach (['Maklumat Asas', 'Soalan', 'Pengesahan'] as $n => $tajuk)
                        <div class="flex flex-col items-center gap-2">
                            <span class="grid place-items-center size-10 rounded-full bg-white text-[17px] font-semibold
                                {{ $n === 0 ? 'border-[3px] border-[#1a6bf0] text-[#1a6bf0] shadow-[0_0_12px_rgba(26,107,240,0.45)]' : 'border-[1.5px] border-[#d5deea] text-[#4a5872]' }}">{{ $n + 1 }}</span>
                            <span class="text-[14px] font-medium text-white">{{ $tajuk }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Kad Maklumat Asas --}}
            <div class="relative mx-4 mt-3 flex flex-col gap-2 rounded-3xl bg-white px-4 pt-4 pb-3.5 shadow-[0_10px_30px_rgba(27,58,107,0.08)]">
                <div class="flex items-center gap-3.5 pb-1.5 pl-0.5">
                    <span class="grid place-items-center size-[46px] shrink-0 rounded-full bg-gradient-to-r from-[#1565ee] to-[#3a8dff] text-white">
                        <svg class="size-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12a4.5 4.5 0 100-9 4.5 4.5 0 000 9zm0 2c-3.3 0-9 1.7-9 5v2h18v-2c0-3.3-5.7-5-9-5z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[18px] font-bold tracking-[-0.01em]">Maklumat Asas</p>
                        <p class="mt-0.5 text-[12px] leading-4 text-[#5a6a85]">Sila pastikan maklumat anda adalah betul dan terkini.</p>
                    </div>
                </div>

                @php $baris = 'flex items-center gap-3.5 rounded-xl bg-[#f3f6fb] py-2 pl-4 pr-3.5 min-h-[53px]'; @endphp

                <div class="{{ $baris }}">
                    <svg class="size-[22px] shrink-0 text-[#1f3a63]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12a4.5 4.5 0 100-9 4.5 4.5 0 000 9zm0 2c-3.3 0-9 1.7-9 5v2h18v-2c0-3.3-5.7-5-9-5z"/></svg>
                    <div class="min-w-0 flex-1">
                        <p class="text-[12px] text-[#5a6a85]">Nama Pegawai</p>
                        <p class="truncate text-[15px] leading-5 font-medium">{{ $user->name }}</p>
                    </div>
                </div>

                {{-- Pegawai terakhir / pengganti (pilihan): ikut bahagian jadual --}}
                <label class="{{ $baris }} relative">
                    <svg class="size-[22px] shrink-0 text-[#1f3a63]" fill="currentColor" viewBox="0 0 24 24"><path d="M16 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7zM8 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7zm0 2c-2.7 0-8 1.3-8 4v3h10v-3c0-1.1.5-2.1 1.3-2.9C10.2 13.4 9 13 8 13zm8 0c-2.7 0-8 1.3-8 4v3h16v-3c0-2.7-5.3-4-8-4z"/></svg>
                    <div class="min-w-0 flex-1">
                        <p class="text-[12px] text-[#5a6a85]">Nama Pegawai Terakhir / Pengganti <span class="italic">(Pilihan)</span></p>
                        <p class="truncate text-[15px] leading-5 font-medium" :class="pegawaiTerakhir ? '' : 'text-[#8a97ad]'"
                            x-text="pegawaiTerakhir || (penggantiBahagian.length ? 'Tiada / pilih pegawai' : 'Tiada pegawai dalam bahagian')"></p>
                    </div>
                    <svg class="size-[22px] shrink-0 text-[#1f3a63]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                    <select name="nama_pegawai_terakhir" x-model="pegawaiTerakhir" :disabled="!penggantiBahagian.length"
                        class="absolute inset-0 opacity-0" aria-label="Pilih nama pegawai terakhir atau pengganti">
                        <option value="">Tiada</option>
                        <template x-for="p in penggantiBahagian" :key="p.name">
                            <option :value="p.name" x-text="p.jawatan ? `${p.name} (${p.jawatan})` : p.name" :selected="p.name === pegawaiTerakhir"></option>
                        </template>
                    </select>
                </label>

                {{-- <div class="{{ $baris }}">
                    <svg class="size-[22px] shrink-0 text-[#1f3a63]" fill="currentColor" viewBox="0 0 24 24"><path d="M10 3h4a2 2 0 012 2v1h3a2 2 0 012 2v3H3V8a2 2 0 012-2h3V5a2 2 0 012-2zm0 3h4V5h-4v1zM3 13h7v1a1 1 0 001 1h2a1 1 0 001-1v-1h7v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5z"/></svg>
                    <div class="min-w-0 flex-1">
                        <p class="text-[12px] text-[#5a6a85]">Jawatan</p>
                        <p class="truncate text-[15px] leading-5 font-medium">Pegawai Bertugas</p>
                    </div>
                </div> --}}

                {{-- Tarikh: pilih jadual jika lebih dari satu --}}
                <label class="{{ $baris }} relative">
                    <svg class="size-[22px] shrink-0 text-[#1f3a63]" fill="currentColor" viewBox="0 0 24 24"><path d="M7 2h2v2h6V2h2v2h2a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2h2V2zM5 9v11h14V9H5zm2 2h2v2H7v-2zm4 0h2v2h-2v-2zm4 0h2v2h-2v-2zm-8 4h2v2H7v-2zm4 0h2v2h-2v-2z"/></svg>
                    <div class="min-w-0 flex-1">
                        <p class="text-[12px] text-[#5a6a85]">Tarikh Bertugas</p>
                        <p class="truncate text-[15px] leading-5 font-medium" x-text="jadual?.tarikh ?? '-'"></p>
                    </div>
                    @if ($jaduals->count() > 1)
                        <svg class="size-[22px] shrink-0 text-[#1f3a63]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                        <select x-model="jadualId" class="absolute inset-0 opacity-0" aria-label="Pilih tarikh bertugas">
                            <template x-for="j in jaduals" :key="j.id">
                                <option :value="j.id" x-text="j.kod ? `${j.pendek} · ${j.kod}` : j.pendek" :selected="String(j.id) === String(jadualId)"></option>
                            </template>
                        </select>
                    @endif
                </label>

                {{-- Lokasi: baca sahaja, ikut jadual yang dipilih --}}
                <div class="flex items-center gap-3.5 rounded-xl bg-[#eef2f7] py-2 pl-4 pr-3.5 min-h-[53px]" aria-readonly="true">
                    <svg class="size-[22px] shrink-0 text-[#1f3a63]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a7 7 0 00-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 00-7-7zm0 9.5A2.5 2.5 0 1112 6.5a2.5 2.5 0 010 5z"/></svg>
                    <div class="min-w-0 flex-1">
                        <p class="text-[12px] text-[#5a6a85]">Lokasi Bertugas</p>
                        <p class="line-clamp-2 text-[15px] leading-5 font-medium text-black" x-text="jadual?.lokasi ?? '-'"></p>
                    </div>

                </div>
            </div>

            <div class="flex-1"></div>

            {{-- Hiasan daun bawah --}}
            <svg class="pointer-events-none absolute bottom-0 left-0 h-[120px] w-[110px]" viewBox="0 0 110 120" aria-hidden="true">
                <path d="M-10 120 C 0 70, 30 50, 62 58 C 50 86, 24 110, -10 120 Z" fill="#fcd34d" fill-opacity="0.55"/>
                <path d="M-6 96 C 6 66, 22 50, 40 44" fill="none" stroke="#fbbf24" stroke-opacity="0.5" stroke-width="1.5"/>
            </svg>
            <svg class="pointer-events-none absolute bottom-0 right-0 h-[150px] w-[130px]" viewBox="0 0 130 150" aria-hidden="true">
                <path d="M140 40 C 96 40, 60 74, 58 126 C 100 124, 136 96, 140 40 Z" fill="#93c5fd" fill-opacity="0.55"/>
                <path d="M140 92 C 108 92, 84 116, 82 150 L 140 150 Z" fill="#3b82f6" fill-opacity="0.35"/>
                <path d="M136 46 C 104 66, 80 92, 64 122" fill="none" stroke="#60a5fa" stroke-opacity="0.6" stroke-width="1.5"/>
                <path d="M30 150 C 34 128, 50 116, 70 114 C 66 134, 52 146, 30 150 Z" fill="#fcd34d" fill-opacity="0.6"/>
            </svg>

            <div class="relative px-5 pt-4 pb-selamat">
                <button type="button" @click="seterusnya()" :disabled="!jadual" class="{{ $butangUtama }} h-[54px] w-full rounded-[27px]">
                    Seterusnya
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                </button>
                <div class="mt-5 flex justify-center gap-2.5">
                    <span class="size-2 rounded-full bg-[#1a6bf0]"></span>
                    <span class="size-2 rounded-full bg-[#c9d3e0]"></span>
                    <span class="size-2 rounded-full bg-[#c9d3e0]"></span>
                </div>
                <div class="mt-5 text-center items-center justify-center gap-2 text-[12px] font-semibold tracking-[0.08em] text-black">

                    <span class="text-center">Hak Cipta Terpelihara 2026</span>
                    <br/>
                    <span class="text-center">Kementerian Perpaduan Negara.</span>
                    {{-- <span class="h-4 w-px bg-[#1f3a63]/40"></span>
                    <span>INKLUSIF</span>
                    <span class="h-4 w-px bg-[#1f3a63]/40"></span>
                    <span>SEJAHTERA</span> --}}
                </div>
            </div>

            @include('partials.mobile-bottom-nav', ['aktif' => 'laporan'])
        </section>

        {{-- Kepala langkah 2 & 3 --}}
        @php
            $kepala = function (int $n) {
                return '
                <div class="absolute inset-x-0 top-0 h-[232px] latar-kpn-langit"></div>
                <div class="relative px-6 pt-selamat">
                    <div class="relative flex items-start justify-center">
                        <button type="button" @click="sebelumnya()" aria-label="Kembali"
                            class="absolute left-0 top-0 grid place-items-center size-8 rounded-full border border-white/55 bg-white/[0.16] text-white active:scale-95 transition">
                            <svg class="size-[22px]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/></svg>
                        </button>
                        <div class="pt-1 text-center mx-auto">
                            <p class="text-[20px] font-semibold tracking-[-0.01em] text-white mx-auto text-center ms-5">Laporan Pegawai Bertugas</p>
                            <p class="mt-1 text-[15px] text-white/90">Langkah ' . $n . ' daripada 3</p>
                        </div>
                    </div>
                    <div class="mt-5 flex justify-center gap-1">
                        <span class="h-1.5 w-[75px] rounded-full bg-[#2f86ff]"></span>
                        <span class="h-1.5 w-[75px] rounded-full bg-[#2f86ff]"></span>
                        <span class="h-1.5 w-[75px] rounded-full ' . ($n === 3 ? 'bg-[#2f86ff]' : 'bg-white/70') . '"></span>
                    </div>
                </div>';
            };
        @endphp

        {{-- ===================== LANGKAH 2 · SOALAN ===================== --}}
        <section x-show="langkah === 2" x-cloak class="relative min-h-[100dvh] flex flex-col">
            {{-- Hiasan bawah: corak bunga (kiri) + tompok biru/kuning (kanan) --}}
           <svg class="pointer-events-none absolute bottom-0 left-0 h-[120px] w-[110px]" viewBox="0 0 110 120" aria-hidden="true">
                <path d="M-10 120 C 0 70, 30 50, 62 58 C 50 86, 24 110, -10 120 Z" fill="#fcd34d" fill-opacity="0.55"/>
                <path d="M-6 96 C 6 66, 22 50, 40 44" fill="none" stroke="#fbbf24" stroke-opacity="0.5" stroke-width="1.5"/>
            </svg>
            <svg class="pointer-events-none absolute bottom-0 right-0 h-[150px] w-[130px]" viewBox="0 0 130 150" aria-hidden="true">
                <path d="M140 40 C 96 40, 60 74, 58 126 C 100 124, 136 96, 140 40 Z" fill="#93c5fd" fill-opacity="0.55"/>
                <path d="M140 92 C 108 92, 84 116, 82 150 L 140 150 Z" fill="#3b82f6" fill-opacity="0.35"/>
                <path d="M136 46 C 104 66, 80 92, 64 122" fill="none" stroke="#60a5fa" stroke-opacity="0.6" stroke-width="1.5"/>
                <path d="M30 150 C 34 128, 50 116, 70 114 C 66 134, 52 146, 30 150 Z" fill="#fcd34d" fill-opacity="0.6"/>
            </svg>
            <div class="absolute inset-x-0 top-[150px] h-[90px] z-[1]">{!! $gelombang !!}</div>
            {!! $kepala(2) !!}

            {{-- Kad Soalan --}}
            <div class="relative z-[2] mx-[18px] mt-10 flex flex-col gap-[18px] rounded-3xl bg-white px-4 pt-5 pb-[18px] shadow-[0_10px_30px_rgba(27,58,107,0.08)]">

                {{-- Soalan senarai semak --}}
                <template x-if="!skrinAkhir && semasa">
                    <div class="flex flex-col gap-4">
                        {{-- Nombor soalan + butang senarai --}}
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-[#eaf2ff] px-3.5 py-1.5 text-[15px] font-semibold tabular-nums text-[#1a6bf0]">
                                <span x-text="String(indeks + 1).padStart(2, '0')"></span>
                                <span class="font-medium text-[#8aa6d6]" x-text="` / ${String(jumlahSoalan).padStart(2, '0')}`"></span>
                            </span>
                            <button type="button" @click="senaraiBuka = true" aria-label="Senarai soalan"
                                class="grid place-items-center size-11 rounded-2xl bg-[#eaf2ff] text-[#1a6bf0] active:scale-95 transition">
                                <svg class="size-[22px]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1.3" fill="currentColor"/><circle cx="4.5" cy="12" r="1.3" fill="currentColor"/><circle cx="4.5" cy="18" r="1.3" fill="currentColor"/></svg>
                            </button>
                        </div>

                        {{-- Soalan --}}
                        <div>
                            <p x-show="semasa.induk" class="mb-1 text-[13px] font-semibold text-[#1e66e0]" x-text="semasa.induk"></p>
                            <p class="text-[21px] leading-[28px] font-bold tracking-[-0.015em]" x-text="semasa.teks"></p>
                        </div>

                        {{-- Ilustrasi: perisai atas bangunan --}}
                        <img src="{{ asset('asset/gambar.png') }}" alt="" aria-hidden="true" class="mx-auto -my-1 h-auto w-full max-w-[300px] select-none" draggable="false">

                        <p class="text-center text-[13px] leading-[19px] text-[#5a6a85]">Pastikan anda meneliti semua kawasan<br>sebelum menjawab.</p>

                        {{-- Pilihan Ya / Tidak --}}
                        <div class="grid grid-cols-2 gap-3">
                            <template x-for="p in pilihan" :key="p.nilai">
                                <button type="button" @click="pilih(p.nilai)"
                                    class="flex flex-col items-center gap-2.5 rounded-2xl border-[1.5px] py-4 transition active:scale-[0.98]"
                                    :class="jawapan[semasa.kunci] === p.nilai
                                        ? (p.nilai === '/' ? 'border-[#3a86f5] bg-[#eef5ff]' : 'border-[#f05252] bg-[#fff1f1]')
                                        : 'border-[#e6ecf4] bg-white shadow-[0_4px_12px_rgba(27,58,107,0.05)]'">
                                    <span class="grid place-items-center size-10 rounded-full transition"
                                          :class="jawapan[semasa.kunci] === p.nilai
                                              ? (p.nilai === '/' ? 'bg-[#1a6bf0] text-white shadow-[0_4px_10px_rgba(26,107,240,0.35)]' : 'bg-[#e02424] text-white shadow-[0_4px_10px_rgba(224,36,36,0.3)]')
                                              : 'bg-[#eef1f6] text-[#4a5872]'">
                                        <svg x-show="p.nilai === '/'" class="size-5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        <svg x-show="p.nilai === 'X'" class="size-5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                                    </span>
                                    <span class="text-[17px] font-bold tracking-[-0.01em]"
                                          :class="jawapan[semasa.kunci] === p.nilai ? (p.nilai === '/' ? 'text-[#1a3f8f]' : 'text-[#9b1c1c]') : ''"
                                          x-text="p.tajuk"></span>
                                </button>
                            </template>
                        </div>

                        {{-- Tiada / Tidak berkaitan + catatan --}}
                        <div class="-mt-1 flex items-center justify-between gap-2 text-[13px]">
                            <button type="button" @click="pilih('-')"
                                class="flex items-center gap-1.5 rounded-full px-2.5 py-1.5 font-medium transition"
                                :class="jawapan[semasa.kunci] === '-' ? 'bg-[#4b5563] text-white' : 'text-[#5a6a85] hover:bg-[#f3f6fb]'">
                                <span class="grid place-items-center size-4 rounded-full border text-[11px] leading-none"
                                      :class="jawapan[semasa.kunci] === '-' ? 'border-white' : 'border-[#9aa6ba]'">−</span>
                                Tidak berkaitan
                            </button>
                            <button type="button" x-show="!perluCatatan" @click="catatanBuka = true"
                                class="rounded-full px-2.5 py-1.5 font-medium text-[#1a6bf0] hover:bg-[#eef5ff]">+ Tambah catatan</button>
                        </div>

                        <div x-show="perluCatatan" x-transition.opacity>
                            <label class="mb-1.5 block text-[13px] font-semibold" :class="jawapan[semasa.kunci] === 'X' ? 'text-[#c81e1e]' : 'text-[#0e1e3b]'">
                                Catatan <span class="font-normal text-[#5a6a85]" x-text="jawapan[semasa.kunci] === 'X' ? '(sila nyatakan butiran)' : '(pilihan)'"></span>
                            </label>
                            <input type="text" x-model="catatan[semasa.kunci]"
                                :placeholder="semasa.induk ? 'Catatan...' : 'Nama pegawai / Catatan...'"
                                class="w-full h-11 rounded-xl border-[#d5deea] bg-[#f3f6fb] px-3.5 text-[15px] focus:border-[#3a86f5] focus:ring-[#3a86f5]">
                        </div>
                    </div>
                </template>

                {{-- Skrin akhir: Ulasan + Bahagian B --}}
                <template x-if="skrinAkhir">
                    <div class="flex flex-col gap-[18px]">
                        <div class="flex items-center gap-3.5">
                            <span class="grid place-items-center size-[54px] shrink-0 rounded-full bg-[#eaf2ff] text-[#1a6bf0]">
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                            </span>
                            <div>
                                <p class="text-[16px] font-semibold tracking-[-0.01em]">Ulasan &amp; Bahagian B</p>
                                <p class="text-[12px] text-[#5a6a85]">Langkah terakhir sebelum pengesahan</p>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-[13px] font-semibold">Ulasan Keseluruhan Pegawai Bertugas</label>
                            <textarea name="ulasan" x-model="ulasan" rows="3" placeholder="Masukkan ulasan jika ada..."
                                class="w-full rounded-xl border-[#d5deea] bg-[#f3f6fb] px-3.5 py-2.5 text-[15px] focus:border-[#3a86f5] focus:ring-[#3a86f5]"></textarea>
                        </div>

                        <div class="rounded-2xl border border-[#e6ecf4] p-3.5 space-y-3">
                            <div>
                                <p class="text-[14px] font-bold uppercase">Bahagian B</p>
                                <p class="text-[12px] leading-4 text-[#5a6a85]">Dilengkapkan oleh pegawai terakhir meninggalkan pejabat <span class="italic">(Pilihan)</span></p>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[13px] font-semibold">Catatan Tambahan</label>
                                <textarea name="catatan_tambahan" x-model="catatanTambahan" rows="2" placeholder="Catatan tambahan..."
                                    class="w-full rounded-xl border-[#d5deea] bg-[#f3f6fb] px-3.5 py-2.5 text-[15px] focus:border-[#3a86f5] focus:ring-[#3a86f5]"></textarea>
                            </div>
                            <p class="text-[12px] text-[#5a6a85]">
                                Pegawai terakhir:
                                <strong class="text-[#0e1e3b]" x-text="pegawaiTerakhir || 'Tiada'"></strong>
                                · <button type="button" class="font-semibold text-[#1a6bf0]" @click="langkah = 1">Ubah di Maklumat Asas</button>
                            </p>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Lembaran senarai soalan --}}
            <div x-show="senaraiBuka" x-cloak class="fixed inset-0 z-50 mx-auto max-w-md" @keydown.escape.window="senaraiBuka = false">
                <div x-show="senaraiBuka" x-transition.opacity class="absolute inset-0 bg-[#0e1e3b]/40" @click="senaraiBuka = false"></div>
                <div x-show="senaraiBuka" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-full" x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="translate-y-full"
                     class="absolute inset-x-0 bottom-0 max-h-[75dvh] overflow-y-auto rounded-t-3xl bg-white px-4 pt-3 pb-selamat">
                    <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-[#d5deea]"></div>
                    <div class="mb-2 flex items-center justify-between">
                        <p class="text-[17px] font-bold">Senarai Soalan</p>
                        <p class="text-[13px] text-[#5a6a85]" x-text="`${bilangan.ya + bilangan.tidak + bilangan.tiada} / ${jumlahSoalan} dijawab`"></p>
                    </div>
                    <template x-for="(s, i) in soalan" :key="s.kunci">
                        <button type="button" @click="lompat(i)"
                            class="flex w-full items-center gap-3 rounded-xl px-2 py-2.5 text-left"
                            :class="i === indeks ? 'bg-[#eef5ff]' : 'active:bg-[#f3f6fb]'">
                            <span class="grid place-items-center size-7 shrink-0 rounded-full text-[12px] font-bold"
                                  :class="{ 'bg-[#1a6bf0] text-white': jawapan[s.kunci] === '/', 'bg-[#e02424] text-white': jawapan[s.kunci] === 'X', 'bg-[#6b7280] text-white': jawapan[s.kunci] === '-', 'bg-[#eef1f6] text-[#4a5872]': !jawapan[s.kunci] }"
                                  x-text="jawapan[s.kunci] === '/' ? '✓' : jawapan[s.kunci] === 'X' ? '✕' : jawapan[s.kunci] === '-' ? '−' : i + 1"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[11px] text-[#5a6a85]" x-text="`Perkara ${s.label}`"></span>
                                <span class="block truncate text-[14px] font-medium" x-text="s.teks"></span>
                            </span>
                        </button>
                    </template>
                    <button type="button" @click="lompat(jumlahSoalan)" class="mt-1 flex w-full items-center gap-3 rounded-xl px-2 py-2.5 text-left active:bg-[#f3f6fb]">
                        <span class="grid place-items-center size-7 shrink-0 rounded-full bg-[#eef1f6] text-[#4a5872]">
                            <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                        </span>
                        <span class="text-[14px] font-medium">Ulasan &amp; Bahagian B</span>
                    </button>
                </div>
            </div>

            <div class="flex-1 min-h-6"></div>

            <div class="sticky bottom-0 z-[3] grid grid-cols-[157fr_170fr] gap-4 px-6 pt-3 pb-selamat">
                <button type="button" @click="sebelumnya()"
                    class="flex h-[50px] items-center justify-center gap-2.5 rounded-2xl bg-white text-[16px] font-semibold tracking-[-0.01em] shadow-[0_6px_16px_rgba(27,58,107,0.08)] active:scale-[0.98] transition">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6l-6-6 6-6"/></svg>
                    Sebelumnya
                </button>
                <button type="button" @click="seterusnya()" :disabled="!bolehTeruskan" class="{{ $butangUtama }} h-[50px] rounded-2xl">
                    Seterusnya
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                </button>
                <p class="font-poppins col-span-2 mt-3 text-center text-[12px] font-semibold tracking-[0.08em] text-black">
                     <span class="text-center">Hak Cipta Terpelihara 2026</span>
                    <br/>
                    <span class="text-center">Kementerian Perpaduan Negara.</span>
                </p>
            </div>
        </section>

        {{-- ===================== LANGKAH 3 · PENGESAHAN ===================== --}}
        <section x-show="langkah === 3" x-cloak class="relative min-h-[100dvh] flex flex-col">
            <div class="absolute inset-x-0 top-[150px] h-[90px] z-[1]">{!! $gelombang !!}</div>
            {!! $kepala(3) !!}

            {{-- Tanda berjaya + konfeti --}}
            <div class="relative z-[2] mx-auto mt-7 h-[106px] w-full max-w-[393px]">
                @foreach ([[98, 40, '#fbbf24', 20], [114, 82, '#34d399', -25], [138, 0, '#f472b6', 35], [80, 70, '#60a5fa', 60], [278, 14, '#a78bfa', -30], [300, 46, '#fbbf24', 15], [282, 88, '#34d399', 40], [314, 74, '#f472b6', -15]] as [$x, $y, $warna, $putar])
                    <span class="absolute h-3.5 w-2.5 rounded-[3px]" style="left: {{ $x / 393 * 100 }}%; top: {{ $y - 6 }}px; background: {{ $warna }}; transform: rotate({{ $putar }}deg)"></span>
                @endforeach
                <div class="absolute left-1/2 top-0 -translate-x-1/2 grid place-items-center size-[106px] rounded-full bg-[#1a6bf0]/10 ring-8 ring-white/60">
                    <div class="grid place-items-center size-[68px] rounded-full bg-gradient-to-r from-green-500 to-green-800 shadow-[0_0_20px_rgba(26,107,240,0.45)]">
                        <svg class="size-9 text-white" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </div>
                </div>
            </div>

            <div class="relative z-[2] px-6 text-center">
                <h2 class="mt-3 text-[28px] font-bold tracking-[-0.02em]">Pengesahan</h2>
                <p class="mt-1 text-[15px] leading-[22px] text-[#5a6a85]">Sila semak semula maklumat anda sebelum menghantar laporan.</p>
            </div>

            @if ($errors->any())
                <div class="relative z-[2] mx-[19px] mt-3 rounded-xl border border-red-200 bg-red-50 p-3 text-[13px] text-red-700">
                    <ul class="list-disc pl-4">
                        @foreach ($errors->all() as $msg)<li>{{ $msg }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{-- Ringkasan Maklumat --}}
            <div class="relative z-[2] mx-[19px] mt-4 rounded-3xl bg-white px-[18px] pt-4 pb-2 shadow-[0_10px_30px_rgba(27,58,107,0.08)]">
                <div class="flex items-center justify-between">
                    <p class="text-[17px] font-bold tracking-[-0.01em]">Ringkasan Maklumat</p>
                    <button type="button" @click="ubah()" class="flex items-center gap-1.5 rounded-[10px] bg-[#eaf2ff] px-3 py-1.5 text-[15px] font-semibold text-[#1a6bf0] active:scale-95 transition">
                        <svg class="size-[15px]" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                        Ubah
                    </button>
                </div>

                @php
                    $ringkasan = [
                        ['Nama Pegawai', \Illuminate\Support\Js::from($user->name)->toHtml(), 'M12 12a4.5 4.5 0 100-9 4.5 4.5 0 000 9zm0 2c-3.3 0-9 1.7-9 5v2h18v-2c0-3.3-5.7-5-9-5z'],
                        ['Jawatan', "'Pegawai Bertugas'", 'M10 3h4a2 2 0 012 2v1h3a2 2 0 012 2v3H3V8a2 2 0 012-2h3V5a2 2 0 012-2zm0 3h4V5h-4v1zM3 13h7v1a1 1 0 001 1h2a1 1 0 001-1v-1h7v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5z'],
                        ['Tarikh Bertugas', "jadual?.tarikh ?? '-'", 'M7 2h2v2h6V2h2v2h2a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2h2V2zM5 9v11h14V9H5z'],
                        ['Lokasi Bertugas', "jadual?.lokasi ?? '-'", 'M12 2a7 7 0 00-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 00-7-7zm0 9.5A2.5 2.5 0 1112 6.5a2.5 2.5 0 010 5z'],
                    ];
                @endphp

                <div class="divide-y divide-[#e9eef5]">
                    @foreach ($ringkasan as [$tajuk, $nilai, $ikon])
                        <div class="flex items-center gap-4 py-1.5 min-h-[49px]">
                            <svg class="size-[22px] shrink-0 text-[#1f3a63]" fill="currentColor" viewBox="0 0 24 24"><path d="{{ $ikon }}"/></svg>
                            <div class="min-w-0 flex-1">
                                <p class="text-[12px] text-[#5a6a85]">{{ $tajuk }}</p>
                                <p class="truncate text-[15px] leading-5 font-medium" x-text="{{ $nilai }}"></p>
                            </div>
                        </div>
                    @endforeach

                    <div class="flex items-start gap-4 py-2.5">
                        <svg class="mt-0.5 size-[22px] shrink-0 text-[#1f3a63]" fill="currentColor" viewBox="0 0 24 24"><path d="M6 2h8l6 6v12a2 2 0 01-2 2H6a2 2 0 01-2-2V4a2 2 0 012-2zm7 1.5V9h5.5L13 3.5zM8 13h8v1.5H8V13zm0 3.5h8V18H8v-1.5z"/></svg>
                        <div class="min-w-0 flex-1">
                            <p class="text-[12px] text-[#5a6a85]">Jawapan Soalan</p>
                            <p class="text-[15px] leading-5 font-medium"
                               x-text="bilangan.tidak === 0 ? 'Semua perkara telah diperiksa dan dalam keadaan terkawal.' : `${bilangan.tidak} perkara memerlukan perhatian:`"></p>
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                <span class="rounded-full bg-[#eaf2ff] px-2 py-0.5 text-[11px] font-semibold text-[#1a6bf0]" x-text="`${bilangan.ya} Ya`"></span>
                                <span class="rounded-full bg-[#fde8e8] px-2 py-0.5 text-[11px] font-semibold text-[#c81e1e]" x-text="`${bilangan.tidak} Tidak`"></span>
                                <span class="rounded-full bg-[#f3f4f6] px-2 py-0.5 text-[11px] font-semibold text-[#4b5563]" x-text="`${bilangan.tiada} Tiada`"></span>
                            </div>
                            <ul x-show="senaraiTidak.length" class="mt-2 space-y-1 text-[13px] leading-[18px] text-[#c81e1e]">
                                <template x-for="s in senaraiTidak" :key="s.kunci">
                                    <li><span class="font-semibold" x-text="s.label"></span> <span x-text="s.teks"></span><span x-show="catatan[s.kunci]" class="text-[#5a6a85]" x-text="` — ${catatan[s.kunci]}`"></span></li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    <div x-show="ulasan" class="flex items-start gap-4 py-2.5">
                        <svg class="mt-0.5 size-[22px] shrink-0 text-[#1f3a63]" fill="currentColor" viewBox="0 0 24 24"><path d="M4 4h16a2 2 0 012 2v10a2 2 0 01-2 2H8l-4 4V6a2 2 0 012-2z"/></svg>
                        <div class="min-w-0 flex-1">
                            <p class="text-[12px] text-[#5a6a85]">Ulasan</p>
                            <p class="text-[15px] leading-5 font-medium break-words" x-text="ulasan"></p>
                        </div>
                    </div>

                    <div x-show="pegawaiTerakhir" class="flex items-center gap-4 py-1.5 min-h-[49px]">
                        <svg class="size-[22px] shrink-0 text-[#1f3a63]" fill="currentColor" viewBox="0 0 24 24"><path d="M10 3h9a2 2 0 012 2v14a2 2 0 01-2 2h-9v-2h9V5h-9V3zM9 7l1.4 1.4L8.8 10H16v2H8.8l1.6 1.6L9 15l-4-4 4-4z"/></svg>
                        <div class="min-w-0 flex-1">
                            <p class="text-[12px] text-[#5a6a85]">Pegawai Terakhir</p>
                            <p class="truncate text-[15px] leading-5 font-medium" x-text="pegawaiTerakhir"></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex-1 min-h-4"></div>

            <div class="sticky bottom-0 z-[3] overflow-hidden px-5 pt-3 pb-selamat bg-gradient-to-t from-[#f4f8fe] via-[#f4f8fe] to-transparent">
                {{-- Jalur warna bendera (bawah) --}}
                <svg class="pointer-events-none absolute bottom-0 left-0 h-[86px] w-full" viewBox="0 0 393 86" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 10 C 60 18, 110 40, 170 62 C 220 80, 300 82, 393 74 L393 86 L0 86 Z" fill="#ef4444"/>
                    <path d="M0 28 C 60 34, 110 52, 170 70 C 220 84, 300 86, 393 80 L393 86 L0 86 Z" fill="#facc15"/>
                    <path d="M0 44 C 60 48, 110 62, 170 76 C 220 86, 300 88, 393 84 L393 86 L0 86 Z" fill="#1d4ed8"/>
                    <path d="M0 60 C 70 62, 120 72, 180 82 L 0 86 Z" fill="#ffffff" fill-opacity="0.9"/>
                </svg>
                {{-- Geser untuk hantar (slide-to-commit). touch-action:none + pointer capture: halaman tidak bergerak/tergulung semasa menggeser --}}
                <div x-data="{
                        x: 0, max: 0, mula: 0, seret: false,
                        ambang: 0.85,
                        mulaSeret(e) {
                            if (menghantar) return;
                            this.max = this.$refs.trek.clientWidth - this.$refs.pemegang.offsetWidth - 8;
                            this.mula = e.clientX - this.x;
                            this.seret = true;
                            this.$refs.pemegang.setPointerCapture(e.pointerId);
                        },
                        gerak(e) {
                            if (!this.seret) return;
                            this.x = Math.max(0, Math.min(this.max, e.clientX - this.mula));
                        },
                        lepas() {
                            if (!this.seret) return;
                            this.seret = false;
                            if (this.x >= this.max * this.ambang) this.hantar(); else this.x = 0;
                        },
                        hantar() {
                            this.max = this.max || (this.$refs.trek.clientWidth - this.$refs.pemegang.offsetWidth - 8);
                            this.x = this.max;
                            this.$refs.trek.closest('form').requestSubmit();
                            if (!menghantar) this.x = 0; {{-- gagal pengesahan borang: pulangkan pemegang --}}
                        },
                     }"
                     class="touch-none select-none">
                    <div x-ref="trek"
                         class="relative h-12 w-full overflow-hidden rounded-full bg-gradient-to-r from-green-500 to-green-800 drop-shadow-[0_8px_9px_rgba(26,107,240,0.35)] transition-opacity"
                         :class="menghantar && 'opacity-60'">
                        <div class="absolute inset-y-0 left-0 rounded-full bg-white/20" :class="seret ? '' : 'transition-[width] duration-300 ease-out'"
                             :style="`width:${x + 44}px`"></div>
                        <span class="pointer-events-none absolute inset-0 flex items-center justify-center pl-8 text-[16px] font-semibold tracking-[-0.01em] text-white"
                              :style="`opacity:${menghantar ? 1 : Math.max(0, 1 - (x / (max || 1)) * 1.4)}`"
                              x-text="menghantar ? 'Menghantar...' : 'Geser untuk hantar laporan'"></span>
                        <div x-ref="pemegang" role="button" tabindex="0" aria-label="Geser ke kanan untuk hantar laporan"
                             @pointerdown.prevent="mulaSeret($event)" @pointermove="gerak($event)" @pointerup="lepas()" @pointercancel="lepas()"
                             @keydown.enter.prevent="!menghantar && hantar()" @keydown.space.prevent="!menghantar && hantar()"
                             class="absolute left-1 top-1 flex size-10 cursor-grab items-center justify-center rounded-full bg-white text-green-700 shadow-md active:cursor-grabbing"
                             :class="seret ? '' : 'transition-transform duration-300 ease-out'"
                             :style="`transform:translateX(${x}px); touch-action:none`">
                            <svg class="size-[20px]" fill="currentColor" viewBox="0 0 24 24"><path d="M2.5 11.2L20.6 3.4c.8-.3 1.6.5 1.3 1.3l-7.8 18.1c-.3.8-1.5.8-1.8-.1l-2-6.9-6.9-2c-.9-.3-.9-1.5-.1-1.8z"/></svg>
                        </div>
                    </div>
                    <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true" :disabled="menghantar">Hantar Laporan</button>
                </div>
                <p class="mt-3 flex items-center justify-center gap-1.5 text-[13px] text-[#5a6a85]">
                    <svg class="size-[13px]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a5 5 0 00-5 5v3H6a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2v-8a2 2 0 00-2-2h-1V7a5 5 0 00-5-5zm-3 8V7a3 3 0 116 0v3H9z"/></svg>
                    Maklumat anda selamat dan akan direkodkan.
                </p>
                <div class="relative mt-3 flex items-center justify-end gap-2 pb-1 pr-1 text-[#1e3a8a]">
                    <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M12 20s-7-4.3-9-8.6C1.6 8.2 3.6 4.7 7 4.7c2 0 3.4 1 4 2.2h2c.6-1.2 2-2.2 4-2.2 3.4 0 5.4 3.5 4 6.7C19 15.7 12 20 12 20z"/></svg>
                    <div class="leading-[15px]">
                        <p class="text-[12px] font-bold tracking-[0.04em]">MALAYSIA</p>
                        <p class="fon-skrip text-[16px] font-bold">#SatuKeluarga</p>
                    </div>
                </div>
            </div>
        </section>
    </form>
    @endif
</div>
</body>
</html>
