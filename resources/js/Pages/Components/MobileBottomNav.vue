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
        <ul class="pointer-events-auto grid grid-cols-3 items-end rounded-[50px] bg-white/70 ring-white ring-1 px-4 pb-2 pt-2
             shadow-[0_-4px_30px_rgba(27,58,107,0.10)] backdrop-blur-xl backdrop-saturate-150">
            <li v-for="m in menu" :key="m.kunci">
                <a v-if="m.tengah" :href="m.href" :aria-current="m.kunci === props.aktif ? 'page' : undefined"
                    class="flex flex-col items-center gap-1 text-[11px] font-semibold active:scale-95 transition"
                    :class="m.kunci === props.aktif ? 'text-blue-600' : 'text-slate-500'">
                    <span class="-mt-9 grid text-center size-20 place-items-center rounded-full text-[35px] text-white
                        bg-gradient-to-r from-blue-600 to-violet-800  shadow-purple-900/30 ring-1 ring-[#f4f8fe]">
                        <font-awesome-icon :icon="m.fa" />
                    </span>
                    {{ m.label }}
                </a>
                <a v-else :href="m.href" :aria-current="m.kunci === props.aktif ? 'page' : undefined"
                    class="flex flex-col items-center gap-1 py-1 text-[11px] font-semibold transition-colors active:scale-95"
                    :class="m.kunci === props.aktif ? 'text-blue-600' : 'text-blue-400'">
                    <span class="grid size-6 place-items-center text-[25px]">
                        <!-- Ikon rumah -->
                        <svg v-if="m.kunci === 'home'" xmlns="http://www.w3.org/2000/svg" width="1em" height="1em"
                            viewBox="0 0 24 24">
                            <path fill="currentColor" fill-rule="evenodd"
                                d="M2.5192 7.82274C2 8.77128 2 9.91549 2 12.2039V13.725C2 17.6258 2 19.5763 3.17157 20.7881C4.34315 22 6.22876 22 10 22H14C17.7712 22 19.6569 22 20.8284 20.7881C22 19.5763 22 17.6258 22 13.725V12.2039C22 9.91549 22 8.77128 21.4808 7.82274C20.9616 6.87421 20.0131 6.28551 18.116 5.10812L16.116 3.86687C14.1106 2.62229 13.1079 2 12 2C10.8921 2 9.88939 2.62229 7.88403 3.86687L5.88403 5.10813C3.98695 6.28551 3.0384 6.87421 2.5192 7.82274ZM9 17.25C8.58579 17.25 8.25 17.5858 8.25 18C8.25 18.4142 8.58579 18.75 9 18.75H15C15.4142 18.75 15.75 18.4142 15.75 18C15.75 17.5858 15.4142 17.25 15 17.25H9Z"
                                clip-rule="evenodd" />
                        </svg>

                        <!-- Ikon profil -->
                        <svg v-else-if="m.kunci === 'profil'" xmlns="http://www.w3.org/2000/svg" width="1em"
                            height="1em" viewBox="0 0 24 24">
                            <circle cx="12" cy="6" r="4" fill="currentColor" />
                            <path fill="currentColor"
                                d="M20 17.5c0 2.485 0 4.5-8 4.5s-8-2.015-8-4.5S7.582 13 12 13s8 2.015 8 4.5" />
                        </svg>
                    </span>
                    {{ m.label }}
                    <span class="size-1 rounded-full"
                        :class="m.kunci === props.aktif ? 'bg-blue-400' : 'bg-transparent'"></span>
                </a>
            </li>
        </ul>
    </nav>
</template>
