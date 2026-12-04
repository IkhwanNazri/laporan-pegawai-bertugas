<script setup>
/**
 * Bottom navbar untuk Pegawai Bertugas di telefon.
 * Versi Blade yang sama: resources/views/partials/mobile-bottom-nav.blade.php
 */
const props = defineProps({
    aktif: { type: String, required: true }, // home | laporan | profil
})

// fa: nama ikon Font Awesome (mesti didaftarkan dalam resources/js/app.js -> library.add)
// tengah: butang bulat terangkat (gradient)
const menu = [
    { kunci: 'home', label: 'Home', href: '/dashboard', fa: 'house' },
    { kunci: 'laporan', label: 'Laporan', href: '/user/laporan/mobile', fa: 'file-pen', tengah: true },
    { kunci: 'profil', label: 'Profil', href: '/profile', fa: 'user' },
]
</script>

<template>
    <!-- Tab bar kaca terapung, butang tengah terangkat -->
    <nav class="pointer-events-none fixed inset-x-0 bottom-0 z-50 mx-auto max-w-md px-4 font-jakarta
        pb-[max(env(safe-area-inset-bottom),12px)]">
        <ul class="pointer-events-auto grid grid-cols-3 items-end rounded-[28px] bg-white/85 px-4 pb-2 pt-2
            ring-1 ring-white shadow-[0_-4px_30px_rgba(27,58,107,0.10)] backdrop-blur-xl backdrop-saturate-150">
            <li v-for="m in menu" :key="m.kunci">
                <a v-if="m.tengah" :href="m.href" :aria-current="m.kunci === props.aktif ? 'page' : undefined"
                    class="flex flex-col items-center gap-1 text-[11px] font-semibold active:scale-95 transition"
                    :class="m.kunci === props.aktif ? 'text-blue-600' : 'text-slate-500'">
                    <span
                        class="-mt-9 grid size-16 place-items-center rounded-full text-[22px] text-white
                        bg-gradient-to-r from-blue-600 to-violet-800 shadow-lg shadow-purple-900/30 ring-[5px] ring-[#f4f8fe]">
                        <font-awesome-icon :icon="m.fa" />
                    </span>
                    {{ m.label }}
                </a>
                <a v-else :href="m.href" :aria-current="m.kunci === props.aktif ? 'page' : undefined"
                    class="flex flex-col items-center gap-1 py-1 text-[11px] font-semibold transition-colors active:scale-95"
                    :class="m.kunci === props.aktif ? 'text-blue-600' : 'text-slate-400'">
                    <span class="grid size-6 place-items-center text-[20px]">
                        <font-awesome-icon :icon="m.fa" />
                    </span>
                    {{ m.label }}
                    <span class="size-1 rounded-full"
                        :class="m.kunci === props.aktif ? 'bg-blue-600' : 'bg-transparent'"></span>
                </a>
            </li>
        </ul>
    </nav>
</template>
