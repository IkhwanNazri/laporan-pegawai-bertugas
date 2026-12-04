{{-- Dua sel "Nama Pegawai / Jawatan" dan "No. Telefon" bagi satu baris Lampiran A/B --}}
<td>
    @foreach ($senarai as $p)
        <div class="pegawai">
            {{ $p['nama'] }}@if ($p['jawatan'])<span class="jawatan"> / {{ $p['jawatan'] }}@if ($p['gred']) ({{ $p['gred'] }})@endif</span>@endif
            @if ($p['ganti'])<div class="ganti">Pengganti: {{ $p['ganti'] }}</div>@endif
        </div>
    @endforeach
</td>
<td>
    @foreach ($senarai as $p)
        <div class="pegawai">{{ $p['telefon'] ?? '' }}</div>
    @endforeach
</td>
