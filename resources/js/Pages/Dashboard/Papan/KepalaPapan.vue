<script setup>
// Salam, jam & butang tindakan (ikut peranan), arkib, kad dipadam, tetapan kad dan mod susun
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import {
    faArrowsUpDownLeftRight, faBoxArchive, faCalendarDays, faCalendarPlus, faClipboardList, faEnvelopeOpenText,
    faFileCircleCheck, faFileLines, faFloppyDisk, faGear, faLayerGroup, faPrint, faRotateLeft, faTrashCan, faUserPlus, faUserShield,
} from '@fortawesome/free-solid-svg-icons'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { useJamPapan } from './useJamPapan'
import { usePenyusunKad } from './usePenyusunKad'

const props = defineProps({
    user: { type: Object, required: true },
})

const PERANAN = {
    superadmin: { utama: { label: 'Tambah pengguna', href: '/admin/pengguna/create', ikon: faUserPlus }, kedua: { label: 'Log audit', href: '/admin/log-audit', ikon: faClipboardList } },
    admin: { utama: { label: 'Lantik PKA', href: '/admin/lantikan/pka', ikon: faUserShield }, kedua: { label: 'Tetapkan aras', href: '/admin/bahagian', ikon: faLayerGroup } },
    pegawai_keselamatan_aras: { utama: { label: 'Jadual baharu', href: '/pka/jadual/pilihan', ikon: faCalendarPlus }, kedua: { label: 'Cetak jadual', href: '/pka/jadual/cetak', ikon: faPrint } },
    penolong_pegawai_keselamatan_jabatan: { utama: { label: 'Sahkan laporan', href: '/ppkj/pengesahan', ikon: faFileCircleCheck }, kedua: { label: 'Surat lantikan', href: '/surat-lantikan', ikon: faEnvelopeOpenText } },
    pegawai_bertugas: { utama: { label: 'Jadual saya', href: '/user/jadual', ikon: faCalendarDays }, kedua: { label: 'Laporan saya', href: '/user/laporan', ikon: faFileLines } },
}
const peranan = computed(() => PERANAN[props.user.role] ?? PERANAN.pegawai_bertugas)
const bolehTetapKad = computed(() => ['pegawai_keselamatan_aras', 'admin'].includes(props.user.role))

// Nama penuh, huruf besar di awal setiap perkataan (bin/binti kekal huruf kecil)
const namaPenuh = computed(() => (props.user.name ?? '').toLowerCase()
    .replace(/(^|[\s@(])(\S)/g, (m, a, b) => a + b.toUpperCase())
    .replace(/\b(Bin|Binti|Bt|A\/L|A\/P)\b/g, w => w.toLowerCase()))

const { salam, jam, ampm, jamIso, tarikhHariIni } = useJamPapan()
const { arkib, bukaArkib, namaKad, pulihkan, padamKad, senaraiDipadam, bukaPadam, kembalikan, padamKekal, bolehPadamKekal, modSusun, togolSusun } = usePenyusunKad()
</script>

<template>
    <header class="flex flex-wrap items-end justify-between gap-4 px-1 pt-1">
        <div>
            <p class="text-[17px] text-[#1E1B3A] dark:text-[#EEEBFA]">{{ salam }}, <span
                    class="sorot-nama font-semibold">{{ namaPenuh }}</span></p>
            <p class="mt-1 flex items-baseline gap-3">
                <time :datetime="jamIso" class="text-[40px] font-semibold tracking-tight leading-none tabular-nums">{{
                    jam }}<span class="text-[20px] text-black dark:text-[#8F8AA8] ml-1">{{ ampm }}</span></time>
                <span class="text-[15px] font-medium text-[#4A4566] dark:text-[#C9C4DE] capitalize">{{ tarikhHariIni
                    }}</span>
            </p>
        </div>
        <div class="flex items-center gap-2.5">
            <Link :href="peranan.utama.href" :aria-label="peranan.utama.label" class="butang-ikon butang-ungu group/btn">
                <FontAwesomeIcon :icon="peranan.utama.ikon" class="text-[17px]" />
                <span class="tip" role="tooltip">{{ peranan.utama.label }}</span>
            </Link>
            <Link :href="peranan.kedua.href" :aria-label="peranan.kedua.label" class="butang-ikon butang-kaca group/btn">
                <FontAwesomeIcon :icon="peranan.kedua.ikon" class="text-[17px]" />
                <span class="tip" role="tooltip">{{ peranan.kedua.label }}</span>
            </Link>
            <div v-if="arkib.length" class="relative">
                <button type="button" @click="bukaArkib = !bukaArkib; bukaPadam = false" :aria-expanded="bukaArkib" aria-label="Kad diarkib"
                    class="butang-ikon butang-kaca group/btn">
                    <FontAwesomeIcon :icon="faBoxArchive" class="text-[17px]" />
                    <span
                        class="absolute -right-1 -top-1 min-w-[20px] h-5 px-1 grid place-items-center rounded-full bg-[#4B2E91] text-white text-[11px] font-semibold tabular-nums">{{
                        arkib.length }}</span>
                    <span class="tip" role="tooltip">Kad diarkib</span>
                </button>
                <div v-if="bukaArkib"
                    class="absolute right-0 top-[calc(100%+10px)] z-50 w-72 rounded-3xl bg-white dark:bg-[#1A1826] p-3 shadow-[0_24px_60px_-20px_rgba(60,35,130,.55)] ring-1 ring-[#EDE7FB]">
                    <p class="px-2 pb-2 text-[12px] font-semibold uppercase tracking-wider text-[#8E89A6] dark:text-[#8F8AA8]">
                        Kad diarkib</p>
                    <ul class="max-h-72 overflow-y-auto">
                        <li v-for="w in arkib" :key="w"
                            class="flex items-center justify-between gap-3 rounded-2xl px-2 py-2 hover:bg-[#F7F4FE] dark:hover:bg-white/5">
                            <span class="min-w-0 truncate text-[13px] font-medium">{{ namaKad(w) }}</span>
                            <button type="button" @click="pulihkan(w)"
                                class="inline-flex shrink-0 items-center gap-1.5 h-8 px-3 rounded-full ring-1 ring-[#E1DBF2] dark:ring-white/[.06] text-[12px] font-medium text-[#4B2E91] dark:text-[#C4B5FD] hover:bg-white">
                                <FontAwesomeIcon :icon="faRotateLeft" /> Pulihkan
                            </button>
                            <button type="button" @click="padamKad(w)" :aria-label="`Padam kad ${namaKad(w)}`"
                                class="grid shrink-0 place-items-center w-8 h-8 -ml-1.5 rounded-full ring-1 ring-[#E1DBF2] dark:ring-white/[.06] text-[12px] text-[#6B6680] dark:text-[#8F8AA8] hover:bg-white hover:text-[#C0392B]">
                                <FontAwesomeIcon :icon="faTrashCan" />
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
            <div v-if="senaraiDipadam.length" class="relative">
                <button type="button" @click="bukaPadam = !bukaPadam; bukaArkib = false" :aria-expanded="bukaPadam"
                    aria-label="Kad dipadam" class="butang-ikon butang-kaca group/btn">
                    <FontAwesomeIcon :icon="faTrashCan" class="text-[17px]" />
                    <span
                        class="absolute -right-1 -top-1 min-w-[20px] h-5 px-1 grid place-items-center rounded-full bg-[#C0392B] text-white text-[11px] font-semibold tabular-nums">{{
                        senaraiDipadam.length }}</span>
                    <span class="tip" role="tooltip">Kad dipadam</span>
                </button>
                <div v-if="bukaPadam"
                    class="absolute right-0 top-[calc(100%+10px)] z-50 w-72 rounded-3xl bg-white dark:bg-[#1A1826] p-3 shadow-[0_24px_60px_-20px_rgba(60,35,130,.55)] ring-1 ring-[#EDE7FB]">
                    <p class="px-2 pb-2 text-[12px] font-semibold uppercase tracking-wider text-[#8E89A6] dark:text-[#8F8AA8]">
                        Kad dipadam</p>
                    <ul class="max-h-72 overflow-y-auto">
                        <li v-for="w in senaraiDipadam" :key="w"
                            class="flex items-center justify-between gap-3 rounded-2xl px-2 py-2 hover:bg-[#F7F4FE] dark:hover:bg-white/5">
                            <span class="min-w-0 truncate text-[13px] font-medium">{{ namaKad(w) }}</span>
                            <button type="button" @click="kembalikan(w)"
                                class="inline-flex shrink-0 items-center gap-1.5 h-8 px-3 rounded-full ring-1 ring-[#E1DBF2] dark:ring-white/[.06] text-[12px] font-medium text-[#4B2E91] dark:text-[#C4B5FD] hover:bg-white">
                                <FontAwesomeIcon :icon="faRotateLeft" /> Kembalikan
                            </button>
                            <button v-if="bolehPadamKekal(w)" type="button" @click="padamKekal(w)"
                                :aria-label="`Padam kekal kad ${namaKad(w)}`"
                                class="grid shrink-0 place-items-center w-8 h-8 -ml-1.5 rounded-full ring-1 ring-[#E1DBF2] dark:ring-white/[.06] text-[12px] text-[#6B6680] dark:text-[#8F8AA8] hover:bg-white hover:text-[#C0392B]">
                                <FontAwesomeIcon :icon="faTrashCan" />
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
            <Link v-if="bolehTetapKad" href="/tetapan" aria-label="Tetapan kad" class="butang-ikon butang-kaca group/btn">
                <FontAwesomeIcon :icon="faGear" class="text-[17px]" />
                <span class="tip" role="tooltip">Tetapan kad</span>
            </Link>
            <button type="button" @click="togolSusun" :aria-pressed="modSusun"
                :aria-label="modSusun ? 'Simpan susunan' : 'Susun kad'"
                :class="['butang-ikon group/btn', modSusun ? 'butang-hijau' : 'butang-kaca']">
                <FontAwesomeIcon :icon="modSusun ? faFloppyDisk : faArrowsUpDownLeftRight" class="text-[17px]" />
                <span class="tip" role="tooltip">{{ modSusun ? 'Simpan susunan' : 'Susun kad' }}</span>
            </button>
        </div>
    </header>
</template>
