{{-- Laporan Pematuhan Jadual Pegawai Bertugas (Demo SPB 9/12/2026 perkara 9a). Dijana oleh LaporanMuatTurunController. --}}
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pematuhan Jadual</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 8.5pt; color: #000; }
        h1 { font-size: 12pt; text-align: center; margin: 0 0 2pt; }
        .sub { text-align: center; font-size: 9pt; margin-bottom: 10pt; }
        table { border-collapse: collapse; width: 100%; }
        .meta td { padding: 1.5pt 0; font-size: 9pt; }
        .meta td.l { width: 90pt; font-weight: bold; }
        .ring { margin: 8pt 0 10pt; }
        .ring td { border: 0.75pt solid #000; padding: 4pt; text-align: center; width: 12.5%; }
        .ring b { display: block; font-size: 12pt; }
        .data th, .data td { border: 0.6pt solid #000; padding: 3pt 4pt; vertical-align: top; }
        .data th { background: #e9e6f3; font-size: 8pt; text-align: left; }
        .tepat { color: #146c43; font-weight: bold; }
        .lewat { color: #9a6700; font-weight: bold; }
        .tidak { color: #b02a37; font-weight: bold; }
        .kecil { font-size: 7.5pt; color: #444; }
        .kaki { margin-top: 10pt; font-size: 7.5pt; color: #444; }
    </style>
</head>
<body>
    <h1>LAPORAN PEMATUHAN JADUAL PEGAWAI BERTUGAS</h1>
    <div class="sub">KEMENTERIAN PERPADUAN NEGARA</div>

    <table class="meta">
        <tr><td class="l">Bahagian</td><td>: {{ $bahagian }}</td></tr>
        <tr><td class="l">Tempoh</td><td>: {{ $dari->format('d/m/Y') }} hingga {{ $hingga->format('d/m/Y') }}</td></tr>
    </table>

    <table class="ring">
        <tr>
            <td><b>{{ $ringkasan['hari'] }}</b>Hari bertugas</td>
            <td><b>{{ $ringkasan['dihantar'] }}</b>Laporan dihantar</td>
            <td><b>{{ $ringkasan['tepat'] }}</b>Tepat masa</td>
            <td><b>{{ $ringkasan['lewat'] }}</b>Lewat</td>
            <td><b>{{ $ringkasan['tidak'] }}</b>Tidak dihantar</td>
            <td><b>{{ $ringkasan['peratus'] }}%</b>Pematuhan</td>
            <td><b>{{ $ringkasan['peratus_tepat'] }}%</b>Tepat masa</td>
            <td><b>{{ $ringkasan['isu'] }}</b>Isu (X)</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:16pt">Bil</th>
                <th>Tarikh</th>
                <th>Jenis</th>
                <th>Aras</th>
                <th>Bahagian</th>
                <th>Pegawai Bertugas</th>
                <th>Kod Laporan</th>
                <th>Masa Dihantar</th>
                <th>Pematuhan</th>
                <th>Isu</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($baris as $i => $b)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($b['tarikh'])->locale('ms')->translatedFormat('d/m/Y (D)') }}</td>
                    <td>{{ $b['jenis'] }}</td>
                    <td>{{ $b['aras'] }}</td>
                    <td>{{ $b['bahagian'] }}</td>
                    <td>{{ $b['pegawai'] }}@if ($b['wakil'])<br><span class="kecil">Dihantar oleh wakil: {{ $b['wakil'] }}</span>@endif</td>
                    <td>{{ $b['kod_laporan'] ?? '-' }}</td>
                    <td>{{ $b['dihantar_pada'] ?? '-' }}</td>
                    <td class="{{ ['Tepat masa' => 'tepat', 'Lewat' => 'lewat', 'Tidak dihantar' => 'tidak'][$b['status']] ?? '' }}">{{ $b['status'] }}</td>
                    <td>{{ $b['isu'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center; padding:12pt">Tiada jadual bertugas dalam tempoh ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="kaki">
        Tepat masa: laporan dihantar pada hari bertugas atau selewat-lewatnya jam 9.00 pagi hari bekerja berikutnya (Garis Panduan, Lampiran C).
        "Belum tiba" tidak dikira dalam peratus pematuhan.<br>
        Dijana oleh {{ $oleh }} pada {{ $dijana->format('d/m/Y H:i') }} melalui Sistem Pegawai Bertugas.
    </div>
</body>
</html>
