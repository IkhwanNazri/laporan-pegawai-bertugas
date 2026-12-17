<script setup>
/**
 * Butang pil sidebar.
 *   dipilih : pil ungu berkilat, teks putih
 *   hover   : sama seperti dipilih (pil ungu berkilat) meluncur dari kiri
 */
import { computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { tandaKlikSidebar } from '../../composables/useLoadingSidebar.js'

const props = defineProps({
    href: { type: String, required: true },
    active: { type: Boolean, default: false },
    label: { type: String, required: true },
    shortLabel: { type: String, default: null },
    open: { type: Boolean, default: true },
    // 'post' untuk tindakan seperti log keluar (dihantar melalui Inertia: token CSRF sentiasa terkini).
    method: { type: String, default: 'get' },
    danger: { type: Boolean, default: false },
    // Lencana nombor kecil (cth. isu baharu); 0 / tiada = sembunyi
    bil: { type: Number, default: 0 },
})

const isPost = computed(() => props.method.toLowerCase() === 'post')
const hantar = () => router.post(props.href)

const warna = computed(() => {
    if (props.active) return 'pil-aktif'
    if (props.danger) return 'text-[#C2253C] hover:text-white'
    return 'text-[#3A3556] dark:text-[#C9C4DE] hover:text-white'
})
</script>

<template>
    <component :is="isPost ? 'button' : Link" :href="isPost ? undefined : href" :type="isPost ? 'button' : undefined"
        :aria-current="active ? 'page' : undefined" @click.capture="isPost ? hantar() : tandaKlikSidebar()" :class="[
            open
                ? 'flex-row px-4 py-2.5 rounded-full'
                : 'flex-col w-20 h-20 p-2 rounded-full justify-center text-center',
            warna,
        ]" class="relative overflow-hidden group flex items-center text-left transition-colors duration-300">

        <!-- Isian hover meluncur (tiada pada butang dipilih) -->
        <span v-if="!active" :class="danger ? 'isian-merah' : 'isian-kaca'"
            class="absolute left-0 top-0 h-full w-0 transition-all duration-300 ease-out group-hover:w-full"></span>

        <div class="relative z-10 flex items-center w-full" :class="!open && 'flex-col justify-center'">
            <div :class="[open ? 'w-6 h-6' : 'w-8 h-8 mx-auto mb-1', active ? 'text-white' : danger ? 'text-[#E11D48] dark:text-[#FB7185] group-hover:text-white' : 'text-[#7C3AED] dark:text-[#A78BFA] group-hover:text-white']"
                class="flex justify-center items-center transition-[transform,color] duration-200 group-hover:scale-110">
                <slot />
            </div>
            <span v-show="open" class="label-muncul mx-3 font-medium text-sm whitespace-nowrap">{{ label }}</span>
            <span v-if="bil > 0 && open" class="ml-auto grid h-5 min-w-5 place-items-center rounded-full bg-[#E11D48] px-1.5 text-[11px] font-bold leading-none text-white tabular-nums shadow-[0_2px_6px_-1px_rgba(225,29,72,.6)]"
                :aria-label="`${bil} baharu`">{{ bil > 99 ? '99+' : bil }}</span>
            <span v-show="!open" class="text-[10px] font-medium w-full block leading-tight">{{ shortLabel ?? label }}</span>
        </div>
        <span v-if="bil > 0 && !open" class="absolute right-2 top-2 z-10 grid h-4 min-w-4 place-items-center rounded-full bg-[#E11D48] px-1 text-[10px] font-bold leading-none text-white tabular-nums"
            :aria-label="`${bil} baharu`">{{ bil > 99 ? '99+' : bil }}</span>
    </component>
</template>

<style scoped>
/* Dipilih: pil ungu berkilat (gaya ikon) */
.pil-aktif {
    color: #fff;
    background: linear-gradient(145deg, #9F7AEA 0%, #7C3AED 45%, #5B21B6 100%);
    box-shadow: inset 0 -4px 10px rgba(0, 0, 0, .18), inset 0 2px 5px rgba(255, 255, 255, .5), 0 10px 20px -10px rgba(91, 33, 182, .8);
}
.pil-aktif::before {
    content: '';
    position: absolute;
    left: 8%;
    right: 8%;
    top: 2px;
    height: 42%;
    border-radius: 9999px;
    background: linear-gradient(180deg, rgba(255, 255, 255, .55), rgba(255, 255, 255, 0));
    pointer-events: none;
}
/* Hover: sama seperti butang dipilih (pil ungu berkilat), meluncur dari kiri */
.isian-kaca {
    background: linear-gradient(145deg, #9F7AEA 0%, #7C3AED 45%, #5B21B6 100%);
    box-shadow: inset 0 -4px 10px rgba(0, 0, 0, .18), inset 0 2px 5px rgba(255, 255, 255, .5), 0 10px 20px -10px rgba(91, 33, 182, .8);
}
/* Tekan: sama seperti .butang-kilat:active */
.group:active { transform: scale(.96); }
@media (prefers-reduced-motion: reduce) {
    .group:active { transform: none; }
}
.isian-kaca::before {
    content: '';
    position: absolute;
    left: 8%;
    right: 8%;
    top: 2px;
    height: 42%;
    border-radius: 9999px;
    background: linear-gradient(180deg, rgba(255, 255, 255, .55), rgba(255, 255, 255, 0));
}
.isian-merah {
    background: linear-gradient(145deg, #FB7185 0%, #E11D48 55%, #BE123C 100%);
    box-shadow: inset 0 -4px 10px rgba(0, 0, 0, .18), inset 0 2px 5px rgba(255, 255, 255, .45);
}
</style>
