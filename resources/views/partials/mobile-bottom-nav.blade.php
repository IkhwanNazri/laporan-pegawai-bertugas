{{--
    Bottom navbar Pegawai Bertugas (telefon). Sama dengan resources/js/Pages/Components/MobileBottomNav.vue
    Guna: @include('partials.mobile-bottom-nav', ['aktif' => 'laporan'])
--}}
@php
    // fa:     nama ikon Font Awesome (mesti didaftarkan dalam resources/js/app.js -> library.add)
    // tengah: butang bulat terangkat (gradient)
    $menu = [
        'home'    => ['label' => 'Home',    'href' => route('dashboard'),           'fa' => 'house'],
        'laporan' => ['label' => 'Laporan', 'href' => route('user.laporan.mobile'), 'fa' => 'file-pen', 'tengah' => true],
        'profil'  => ['label' => 'Profil',  'href' => route('profile.edit'),        'fa' => 'user'],
    ];
@endphp

{{-- Tab bar kaca terapung, butang tengah terangkat --}}
<nav class="pointer-events-none fixed inset-x-0 bottom-0 z-50 mx-auto max-w-md px-4 font-jakarta pb-[max(env(safe-area-inset-bottom),12px)]">
    <ul class="pointer-events-auto grid grid-cols-3 items-end rounded-[28px] bg-white/85 px-4 pb-2 pt-2 ring-1 ring-white shadow-[0_-4px_30px_rgba(27,58,107,0.10)] backdrop-blur-xl backdrop-saturate-150">
        @foreach ($menu as $kunci => $m)
            @php $aktifIni = $kunci === $aktif; @endphp
            <li>
                @if (! empty($m['tengah']))
                    <a href="{{ $m['href'] }}" @if ($aktifIni) aria-current="page" @endif
                       class="flex flex-col items-center gap-1 text-[11px] font-semibold active:scale-95 transition {{ $aktifIni ? 'text-blue-600' : 'text-slate-500' }}">
                        <span class="-mt-9 grid size-16 place-items-center rounded-full text-[22px] text-white bg-gradient-to-r from-blue-600 to-violet-800 shadow-lg shadow-purple-900/30 ring-[5px] ring-[#f4f8fe]">
                            <i class="fa-solid fa-{{ $m['fa'] }}"></i>
                        </span>
                        {{ $m['label'] }}
                    </a>
                @else
                    <a href="{{ $m['href'] }}" @if ($aktifIni) aria-current="page" @endif
                       class="flex flex-col items-center gap-1 py-1 text-[11px] font-semibold transition-colors active:scale-95 {{ $aktifIni ? 'text-blue-600' : 'text-slate-400' }}">
                        {{-- dom.watch() dalam app.js tukar <i> ini jadi SVG --}}
                        <span class="grid size-6 place-items-center text-[20px]"><i class="fa-solid fa-{{ $m['fa'] }}"></i></span>
                        {{ $m['label'] }}
                        <span class="size-1 rounded-full {{ $aktifIni ? 'bg-blue-600' : 'bg-transparent' }}"></span>
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
