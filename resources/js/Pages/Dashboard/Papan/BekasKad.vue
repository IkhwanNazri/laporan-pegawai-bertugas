<script setup>
// Pembalut setiap kad: boleh diseret dalam mod susun, butang arkib & padam bila dihover
import { faBoxArchive, faTrashCan } from '@fortawesome/free-solid-svg-icons'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { usePenyusunKad } from './usePenyusunKad'

defineProps({
    kunci: { type: String, required: true },
    grup: { type: String, required: true }, // 'utama' | 'sisi'
    indeks: { type: Number, required: true }, // untuk animasi masuk berperingkat
    kelas: { type: String, default: '' }, // lebar grid
})

const { modSusun, seret, sudahMasuk, namaKad, arkibkan, padamKad, mulaSeret, atasKad, tamatSeret, kekunci } = usePenyusunKad()

const KELAS_SUSUN = 'cursor-grab active:cursor-grabbing outline-dashed outline-2 outline-offset-4 outline-[#7C4DFF]/50 hover:outline-[#7C4DFF] focus-visible:outline-[#4B2E91] focus-visible:outline-[3px]'
</script>

<template>
    <div data-kad :draggable="modSusun" :style="{ '--k': indeks }" :tabindex="modSusun ? 0 : undefined"
        :aria-label="modSusun ? `${namaKad(kunci)}: guna anak panah untuk alih` : undefined"
        :class="['group/kad relative bentuk-kad transition-[opacity,transform,box-shadow] duration-200', !sudahMasuk && 'kad-masuk', kelas,
            modSusun && KELAS_SUSUN, seret?.kunci === kunci && 'opacity-40 scale-[.97]']"
        @dragstart="mulaSeret(grup, kunci, $event)" @dragend="tamatSeret" @dragover="atasKad(grup, kunci, $event)"
        @drop.prevent @keydown="modSusun && kekunci(grup, kunci, $event)">
        <span v-if="modSusun"
            class="absolute left-1/2 -translate-x-1/2 -top-2.5 z-30 flex items-center gap-1 h-5 px-2 rounded-full bg-[#4B2E91] text-white text-[10px] font-semibold shadow"
            aria-hidden="true">
            <svg class="w-3 h-2" viewBox="0 0 16 10" fill="currentColor">
                <circle cx="3" cy="2.5" r="1.4" />
                <circle cx="8" cy="2.5" r="1.4" />
                <circle cx="13" cy="2.5" r="1.4" />
                <circle cx="3" cy="7.5" r="1.4" />
                <circle cx="8" cy="7.5" r="1.4" />
                <circle cx="13" cy="7.5" r="1.4" />
            </svg>
            Seret
        </span>
        <button v-if="!modSusun" type="button" @click="arkibkan(kunci)" :aria-label="`Arkibkan kad ${namaKad(kunci)}`"
            class="absolute bottom-3 right-3 z-20 grid place-items-center w-8 h-8 rounded-full bg-white/90 dark:bg-[#1A1826] text-[#6B6680] dark:text-[#8F8AA8] ring-1 ring-[#E1DBF2] dark:ring-white/[.06] shadow-sm opacity-0 transition-opacity group-hover/kad:opacity-100 focus-visible:opacity-100 hover:text-[#4B2E91]">
            <FontAwesomeIcon :icon="faBoxArchive" class="text-[13px]" />
            <span class="tip" role="tooltip">Arkibkan</span>
        </button>
        <button v-if="!modSusun" type="button" @click="padamKad(kunci)" :aria-label="`Padam kad ${namaKad(kunci)}`"
            class="absolute bottom-3 right-12 z-20 grid place-items-center w-8 h-8 rounded-full bg-white/90 dark:bg-[#1A1826] text-[#6B6680] dark:text-[#8F8AA8] ring-1 ring-[#E1DBF2] dark:ring-white/[.06] shadow-sm opacity-0 transition-opacity group-hover/kad:opacity-100 focus-visible:opacity-100 hover:text-[#C0392B]">
            <FontAwesomeIcon :icon="faTrashCan" class="text-[13px]" />
            <span class="tip" role="tooltip">Padam</span>
        </button>
        <div :class="['h-full', modSusun && 'pointer-events-none select-none']">
            <slot />
        </div>
    </div>
</template>
