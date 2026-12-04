{{--
    Jadual Pegawai Bertugas mengikut format rasmi Garis Panduan (Pindaan 2024).
    Lampiran A (harian) / Lampiran B (mingguan). Dipakai untuk pratonton HTML & PDF (dompdf).
    $lampirans: senarai dari JadualCetakController::senaraiLampiran(), $pdf: bool
--}}
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Jadual Pegawai Bertugas</title>
    <style>
        @page { size: A4 portrait; margin: 18mm 20mm 16mm 20mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; color: #000; margin: 0; }

        .halaman { page-break-after: always; }
        .halaman:last-child { page-break-after: auto; }

        .ruj { text-align: right; font-style: italic; font-size: 9.5pt; }
        .lampiran { text-align: right; font-weight: bold; text-decoration: underline; margin-top: 10pt; }
        .tajuk { text-align: center; font-weight: bold; margin: 16pt 0 18pt; line-height: 1.35; }

        table.medan { border-collapse: collapse; margin-bottom: 16pt; width: 100%; }
        table.medan td { padding: 2pt 0; vertical-align: bottom; }
        table.medan td.label { width: 92pt; font-weight: bold; }
        table.medan td.titik { width: 14pt; }
        table.medan td.isi { border-bottom: 0.75pt solid #000; }

        table.kotak { border-collapse: collapse; width: 100%; margin-bottom: 14pt; }
        table.kotak td { border: 0.75pt solid #000; padding: 3pt 5pt; font-weight: bold; }

        table.jadual { border-collapse: collapse; width: 100%; }
        table.jadual th, table.jadual td { border: 0.75pt solid #000; padding: 2.5pt 5pt; vertical-align: middle; }
        table.jadual th { font-weight: bold; text-align: center; background: #dbe5f1; }
        table.jadual th.sub { font-size: 9.5pt; }
        table.jadual td.bil { width: 32pt; }
        table.jadual td.tarikh { white-space: nowrap; }
        table.jadual td.minggu { font-weight: bold; width: 70pt; }
        table.b td { padding: 9pt 5pt; }
        .jawatan { font-size: 9pt; }
        .ganti { font-size: 8.5pt; font-style: italic; }
        .pegawai + .pegawai { margin-top: 3pt; }

        .disediakan { margin-top: 18pt; }

    </style>
    @unless ($pdf)
        {{-- Pratonton dalam pelayar sahaja (dompdf juga membaca @media screen, jadi diasingkan) --}}
        <style>
            @media screen {
                body { background: #e5e7eb; padding: 16px 0; }
                .halaman { background: #fff; width: 210mm; min-height: 297mm; margin: 0 auto 16px; padding: 18mm 20mm 16mm; box-shadow: 0 2px 10px rgba(0,0,0,.15); }
                .kosong { text-align: center; color: #6b7280; padding: 60px 16px; font-family: sans-serif; }
            }
        </style>
    @endunless
</head>
<body>
@forelse ($lampirans as $l)
    <div class="halaman">
        <div class="ruj">Ruj.: {{ \App\Http\Controllers\JadualCetakController::RUJUKAN }}</div>
        <div class="lampiran">LAMPIRAN {{ $l['lampiran'] }}</div>

        <div class="tajuk">
            {{ $l['jenis'] === 'mingguan' ? 'JADUAL PEGAWAI BERTUGAS' : 'JADUAL SISTEM PEGAWAI BERTUGAS' }}<br>
            KEMENTERIAN PERPADUAN NEGARA
        </div>

        <table class="medan">
            <tr><td class="label">Bahagian/ Unit</td><td class="titik">:</td><td class="isi">{{ $l['bahagian'] }}</td></tr>
            <tr><td class="label">Aras</td><td class="titik">:</td><td class="isi">{{ $l['aras'] }}</td></tr>
        </table>

        <table class="kotak">
            <tr><td colspan="2">JADUAL BERTUGAS (PENGGILIRAN SECARA {{ $l['jenis'] === 'mingguan' ? 'MINGGUAN' : 'HARIAN' }})</td></tr>
            <tr><td style="width: 60pt; border-right: 0;">BULAN</td><td style="border-left: 0;">: &nbsp;{{ $l['bulan'] }}</td></tr>
        </table>

        @if ($l['jenis'] === 'mingguan')
            {{-- LAMPIRAN B --}}
            <table class="jadual b">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 70pt;">MINGGU</th>
                        <th rowspan="2" style="width: 120pt;">TARIKH</th>
                        <th colspan="2">MAKLUMAT PEGAWAI BERTUGAS</th>
                    </tr>
                    <tr>
                        <th class="sub">Nama Pegawai / Jawatan</th>
                        <th class="sub" style="width: 80pt;">No. Telefon</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($l['baris'] as $b)
                        <tr>
                            <td class="minggu">{{ $b['minggu'] }}</td>
                            <td class="tarikh">{{ $b['tarikh'] }}</td>
                            @include('jadual.partials.lampiran-pegawai', ['senarai' => $b['pegawai']])
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            {{-- LAMPIRAN A --}}
            <table class="jadual">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 32pt;">BIL</th>
                        <th rowspan="2" style="width: 115pt;">TARIKH</th>
                        <th colspan="2">MAKLUMAT PEGAWAI BERTUGAS</th>
                    </tr>
                    <tr>
                        <th class="sub">Nama Pegawai / Jawatan</th>
                        <th class="sub" style="width: 80pt;">No. Telefon</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($l['baris'] as $i => $b)
                        <tr>
                            <td class="bil">{{ $i + 1 }}.</td>
                            <td class="tarikh">{{ $b['tarikh'] }}</td>
                            @include('jadual.partials.lampiran-pegawai', ['senarai' => $b['pegawai']])
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="disediakan">Jadual disediakan oleh: Pegawai Keselamatan Aras (PKA)</div>
    </div>
@empty
    <div class="halaman kosong">
        Tiada jadual ditemui bagi pilihan ini.<br>
        Pilih Bahagian, Aras dan Jenis untuk mencetak borang jadual kosong.
    </div>
@endforelse
</body>
</html>
