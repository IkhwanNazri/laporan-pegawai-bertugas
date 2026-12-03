<x-app-layout>
    @php
        $role = Auth::user()->role ?? '';
    @endphp

    @if($role === 'superadmin')
        @includeIf('dashboard.superadmin')

    @elseif($role === 'penolong_pegawai_keselamatan_jabatan')
        @includeIf('dashboard.ppkj')

    @elseif($role === 'pegawai_keselamatan_aras')
        @includeIf('dashboard.pka')

    @else

        <div class="hidden md:block">
            @includeIf('dashboard.user')
        </div>


        {{-- Borang mobile ialah halaman penuh sendiri: route user.laporan.mobile --}}
        <div class="block md:hidden p-5">
            <a href="{{ route('user.laporan.mobile') }}" class="block text-center bg-blue-600 text-white font-semibold py-3 rounded-2xl">Isi Laporan Bertugas</a>
        </div>

    @endif
</x-app-layout>
