{{-- Laporan Pegawai Bertugas (Lampiran C), satu halaman bagi setiap laporan. Demo SPB 9/12/2026 perkara 9b. --}}
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <title>Laporan Harian Pegawai Bertugas</title>
    <style>
        @page { margin: 12mm 15mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9pt; color: #000; }
        .halaman { page-break-after: always; }
        .halaman:last-child { page-break-after: auto; }
        .lampiran { text-align: right; font-weight: bold; text-decoration: underline; }
        h1 { font-size: 11pt; text-align: center; margin: 4pt 0 8pt; line-height: 1.35; }
        table { border-collapse: collapse; width: 100%; }
        .meta td { padding: 1pt 0; }
        .meta td.l { width: 120pt; font-weight: bold; }
        .semak th, .semak td { border: 0.6pt solid #000; padding: 2pt 5pt; vertical-align: top; }
        .semak th { background: #eee; }
        .tanda { text-align: center; width: 40pt; font-weight: bold; }
        .x { color: #b02a37; }
        .bhg { font-weight: bold; margin: 8pt 0 3pt; }
        .kotak { border: 0.6pt solid #000; padding: 4pt; min-height: 20pt; }
    </style>
</head>
<body>
@foreach ($laporans as $l)
    @php($status = $l->senarai_semak['status'] ?? [])
    @php($catatan = $l->senarai_semak['catatan'] ?? [])
    <div class="halaman">
        <div class="lampiran">LAMPIRAN C</div>
        <h1>LAPORAN PEGAWAI BERTUGAS<br>KEMENTERIAN PERPADUAN NEGARA</h1>

        <table class="meta">
            <tr><td class="l">Bahagian/ Unit</td><td>: {{ $l->jadual?->bahagian?->nama_bahagian ?? '-' }}</td></tr>
            <tr><td class="l">Aras</td><td>: {{ $l->jadual?->aras ?? '-' }}</td></tr>
            <tr><td class="l">Nama Pegawai Bertugas</td><td>: {{ $l->jadual?->pegawai?->name ?? '-' }}</td></tr>
            <tr><td class="l">Tarikh</td><td>: {{ $l->tarikh_laporan?->locale('ms')->translatedFormat('d.m.Y (l)') }}</td></tr>
            <tr><td class="l">Kod Laporan</td><td>: {{ $l->kod_laporan }}</td></tr>
            @if ($l->dihantar_oleh && $l->dihantar_oleh !== $l->jadual?->user_id)
                <tr><td class="l">Dihantar oleh (wakil)</td><td>: {{ $l->penghantar?->name ?? '-' }}</td></tr>
            @endif
        </table>

        <div class="bhg">BAHAGIAN A: SENARAI SEMAK</div>
        <table class="semak">
            <thead><tr><th style="width:18pt">Bil</th><th>Perkara</th><th class="tanda">/ atau X</th><th>Catatan</th></tr></thead>
            <tbody>
            @foreach ($senaraiSemak as $bil => [$tajuk, $sub])
                @if ($sub)
                    <tr><td>{{ $bil }}</td><td colspan="3">{{ $tajuk }}</td></tr>
                    @foreach ($sub as $i => $s)
                        @php($v = $status[$bil][$i] ?? '')
                        <tr><td></td><td>{{ $s }}</td><td class="tanda {{ strtoupper((string) $v) === 'X' ? 'x' : '' }}">{{ $v ?: '-' }}</td><td>{{ $catatan[$bil][$i] ?? '' }}</td></tr>
                    @endforeach
                @else
                    @php($v = $status[$bil] ?? '')
                    <tr><td>{{ $bil }}</td><td>{{ $tajuk }}</td><td class="tanda {{ strtoupper((string) $v) === 'X' ? 'x' : '' }}">{{ $v ?: '-' }}</td><td>{{ $catatan[$bil] ?? '' }}</td></tr>
                @endif
            @endforeach
            </tbody>
        </table>

        <div class="bhg">Ulasan</div>
        <div class="kotak">{{ $l->ulasan ?: '-' }}</div>
        <div style="margin-top:3pt">Masa dihantar: {{ $l->dihantar_pada?->format('d/m/Y H:i') ?? '-' }}</div>

        <div class="bhg">BAHAGIAN B: PEGAWAI TERAKHIR MENINGGALKAN PEJABAT</div>
        <table class="meta">
            <tr><td class="l">Nama</td><td>: {{ $l->nama_pegawai_terakhir ?: '-' }}</td></tr>
            <tr><td class="l">Catatan tambahan</td><td>: {{ $l->catatan_tambahan ?: '-' }}</td></tr>
        </table>

        <div class="bhg">BAHAGIAN C: PENGESAHAN PPKJ</div>
        <div class="kotak">{{ $l->ulasan_ppkj ?: 'Belum disahkan' }}</div>
        <div style="margin-top:3pt">Status laporan: {{ ['dihantar_ppkj' => 'Menunggu pengesahan PPKJ', 'disahkan' => 'Disahkan PPKJ', 'menunggu_tindakan_user' => 'Menunggu tindakan pegawai', 'selesai' => 'Selesai'][$l->status_pengesahan] ?? $l->status_pengesahan }}</div>
    </div>
@endforeach
</body>
</html>
