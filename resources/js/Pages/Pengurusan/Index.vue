<script setup>
/**
 * Pengurusan (Superadmin & Admin): Bahagian, Pengguna, Lantikan PPKJ & PKA, Surat Lantikan.
 * Konsep sama seperti Pilihan jadual PKA: menu kad kecil dahulu,
 * kandungan seksyen hanya dibuka selepas kad diklik (dengan butang kembali).
 */
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '../../Layouts/AppLayout.vue'
import KadSeksyen from './KadSeksyen.vue'
import KandunganBahagian from '../Admin/Bahagian/KandunganBahagian.vue'
import KandunganPengguna from '../Tetapan/KandunganPengguna.vue'
import KandunganLantikan from './Lantikan/KandunganLantikan.vue'
import KandunganSurat from './Surat/KandunganSurat.vue'

const props = defineProps({
    seksyen: { type: String, default: null }, // null = menu
    jenis: { type: String, default: null }, // lantikan: ppkj | pka (null = pilihan jenis)
    ringkasan: { type: Object, required: true },
    isi: { type: Object, default: () => ({}) }, // props seksyen yang dipilih sahaja
})

const TAJUK = {
    bahagian: 'Bahagian',
    pengguna: 'Pengguna',
    lantikan: 'Lantikan PPKJ & PKA',
    surat: 'Surat Lantikan',
}

const tajukSeksyen = computed(() => {
    if (props.seksyen === 'lantikan' && props.jenis) return `Lantikan ${props.jenis.toUpperCase()}`
    return TAJUK[props.seksyen] ?? ''
})

// Pilihan jenis lantikan: kad PPKJ / PKA dahulu, senarai selepas diklik
const pilihJenis = computed(() => props.seksyen === 'lantikan' && !props.jenis)

// Butang kembali: dari senarai lantikan ke pilihan jenis, selainnya ke menu
const urlKembali = computed(() =>
    props.seksyen === 'lantikan' && props.jenis ? '/pengurusan?seksyen=lantikan' : '/pengurusan')
const teksKembali = computed(() =>
    props.seksyen === 'lantikan' && props.jenis ? 'Lantikan' : 'Pengurusan')
</script>

<template>
    <AppLayout title="Pengurusan">
        <div class="mx-auto w-full max-w-6xl pt-2 pb-12 text-[#1E1B3A] dark:text-[#EEEBFA]">
            <!-- ============ MENU: kad kecil ============ -->
            <template v-if="!seksyen">
                <header class="px-1">
                    <h1 class="text-[30px] font-semibold tracking-[-0.02em]">Pengurusan</h1>
                    <p class="mt-1 text-[14px] text-[#6B6680] dark:text-[#8F8AA8]">
                        Urus bahagian, pengguna, lantikan PPKJ &amp; PKA dan surat lantikan.
                    </p>
                </header>

                <nav class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Seksyen pengurusan">
                    <!-- Bahagian: senarai kod + aras -->
                    <KadSeksyen warna="ungu" label="Bahagian" tajuk="Bahagian" tunda="60ms"
                        huraian="Tetapkan kod, nama dan aras bagi setiap bahagian pejabat."
                        pautan="Buka bahagian" href="/pengurusan?seksyen=bahagian">
                        <template #pratonton>
                            <div class="space-y-2.5">
                                <div class="flex items-baseline justify-between">
                                    <span class="text-[11px] font-semibold uppercase tracking-wide text-[#7A3FD1]">Bahagian</span>
                                    <span class="text-[22px] font-semibold tabular-nums text-[#1C1A22]">{{ ringkasan.bahagian.jumlah }}</span>
                                </div>
                                <div v-for="(l, i) in [['BKP', 80], ['BPM', 60], ['BTM', 40]]" :key="l[0]" class="flex items-center gap-3">
                                    <span class="w-9 text-[11px] text-[#9A95A3]">{{ l[0] }}</span>
                                    <span class="h-2 rounded-full" :class="i === 0 ? 'bg-[#7A3FD1]' : i === 1 ? 'bg-[#A78BFA]' : 'bg-[#C4B5FD]'" :style="{ width: l[1] + '%' }"></span>
                                </div>
                                <p class="text-[11px] text-[#9A95A3]">{{ ringkasan.bahagian.belumAras }} belum ditetapkan aras</p>
                            </div>
                        </template>
                    </KadSeksyen>

                    <!-- Pengguna: baris akaun + peranan -->
                    <KadSeksyen warna="oren" label="Pengguna" tajuk="Pengguna" tunda="120ms"
                        huraian="Urus akaun, peranan dan status pengguna sistem."
                        pautan="Buka pengguna" href="/pengurusan?seksyen=pengguna">
                        <template #pratonton>
                            <div class="space-y-2">
                                <div class="mb-1 flex items-baseline justify-between">
                                    <span class="text-[11px] font-semibold uppercase tracking-wide text-[#EA580C]">Akaun</span>
                                    <span class="text-[22px] font-semibold tabular-nums text-[#1C1A22]">{{ ringkasan.pengguna.jumlah }}</span>
                                </div>
                                <div v-for="(r, i) in [['AH', 'Admin'], ['NS', 'PKA'], ['RZ', 'PPKJ']]" :key="r[0]"
                                    class="flex items-center gap-3 rounded-lg px-1 py-0.5" :class="i === 1 && 'bg-[#FFF3E8]'">
                                    <span class="grid size-6 place-items-center rounded-full bg-white text-[9px] font-bold text-[#4B2E91] ring-1 ring-[#E4DDF5]">{{ r[0] }}</span>
                                    <span class="h-2 flex-1 rounded-full bg-[#8E8A99]/60"></span>
                                    <span class="text-[10px] font-semibold text-[#EA580C]">{{ r[1] }}</span>
                                </div>
                            </div>
                        </template>
                    </KadSeksyen>

                    <!-- Lantikan: dua lajur PPKJ / PKA -->
                    <KadSeksyen warna="ungu" label="Lantikan" tajuk="Lantikan PPKJ & PKA" tunda="180ms"
                        huraian="Lantik pegawai ikut bahagian dan aras, bagi PPKJ dan PKA."
                        pautan="Buka lantikan" href="/pengurusan?seksyen=lantikan">
                        <template #pratonton>
                            <div class="grid grid-cols-2 gap-3">
                                <div v-for="j in [['PPKJ', ringkasan.lantikan.ppkj, 'bg-[#7A3FD1]'], ['PKA', ringkasan.lantikan.pka, 'bg-[#A78BFA]']]" :key="j[0]"
                                    class="rounded-xl bg-[#F5F1FE] p-3">
                                    <p class="text-[11px] font-semibold text-[#4B2E91]">{{ j[0] }}</p>
                                    <p class="mt-1 text-[26px] font-semibold leading-none tabular-nums text-[#1C1A22]">{{ j[1] }}</p>
                                    <div class="mt-3 flex -space-x-1.5">
                                        <span v-for="n in 3" :key="n" class="size-5 rounded-full ring-2 ring-[#F5F1FE]" :class="j[2]" :style="{ opacity: 1 - n * 0.2 }"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </KadSeksyen>

                    <!-- Surat: helaian surat + cop -->
                    <KadSeksyen warna="oren" label="Surat Lantikan" tajuk="Surat Lantikan" tunda="240ms"
                        huraian="Sediakan dan urus templat surat lantikan PPKJ dan PKA."
                        pautan="Buka surat lantikan" href="/pengurusan?seksyen=surat">
                        <template #pratonton>
                            <div class="flex items-start gap-4">
                                <div class="flex-1 space-y-2 pt-1">
                                    <span class="block h-2 w-2/3 rounded-full bg-[#1C1A22]/70"></span>
                                    <span class="block h-1.5 w-full rounded-full bg-[#8E8A99]/40"></span>
                                    <span class="block h-1.5 w-full rounded-full bg-[#8E8A99]/40"></span>
                                    <span class="block h-1.5 w-4/5 rounded-full bg-[#8E8A99]/40"></span>
                                    <span class="block h-1.5 w-2/3 rounded-full bg-[#8E8A99]/40"></span>
                                </div>
                                <div class="grid size-14 flex-none place-items-center rounded-full border-2 border-[#EA580C] text-center text-[#EA580C]">
                                    <span class="text-[18px] font-semibold leading-none tabular-nums">{{ ringkasan.surat.templat }}</span>
                                    <span class="-mt-3 text-[8px] font-semibold">AKTIF</span>
                                </div>
                            </div>
                        </template>
                    </KadSeksyen>
                </nav>
            </template>

            <!-- ============ KANDUNGAN: dibuka selepas kad diklik ============ -->
            <template v-else>
                <header class="flex items-center gap-3 px-1">
                    <Link :href="urlKembali"
                        class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1.5 text-[13px] font-semibold text-[#7A3FD1] shadow-sm ring-1 ring-black/5 transition active:scale-95 dark:bg-[#1A1826] dark:text-[#B48CFF] dark:ring-white/10">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                        {{ teksKembali }}
                    </Link>
                    <h1 class="text-[22px] font-semibold tracking-[-0.02em]">{{ tajukSeksyen }}</h1>
                </header>

                <section class="mt-6" :aria-label="`Kandungan ${tajukSeksyen}`">
                    <!-- Lantikan: pilih jenis dahulu (kad), baru masuk ke senarai -->
                    <nav v-if="pilihJenis" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Jenis lantikan">
                        <KadSeksyen warna="ungu" label="Lantikan" tajuk="Lantikan PPKJ" tunda="60ms"
                            huraian="Lantik Penolong Pegawai Keselamatan Jabatan ikut bahagian."
                            pautan="Buka PPKJ" href="/pengurusan?seksyen=lantikan&jenis=ppkj">
                            <template #pratonton>
                                <div class="rounded-xl bg-[#F5F1FE] p-3">
                                    <p class="text-[11px] font-semibold text-[#4B2E91]">PPKJ</p>
                                    <p class="mt-1 text-[26px] font-semibold leading-none tabular-nums text-[#1C1A22]">{{ ringkasan.lantikan.ppkj }}</p>
                                    <div class="mt-3 flex -space-x-1.5">
                                        <span v-for="n in 4" :key="n" class="size-5 rounded-full bg-[#7A3FD1] ring-2 ring-[#F5F1FE]" :style="{ opacity: 1 - n * 0.15 }"></span>
                                    </div>
                                </div>
                            </template>
                        </KadSeksyen>
                        <KadSeksyen warna="oren" label="Lantikan" tajuk="Lantikan PKA" tunda="120ms"
                            huraian="Lantik Pegawai Keselamatan Aras ikut aras."
                            pautan="Buka PKA" href="/pengurusan?seksyen=lantikan&jenis=pka">
                            <template #pratonton>
                                <div class="rounded-xl bg-[#FFF3E8] p-3">
                                    <p class="text-[11px] font-semibold text-[#9A3A08]">PKA</p>
                                    <p class="mt-1 text-[26px] font-semibold leading-none tabular-nums text-[#1C1A22]">{{ ringkasan.lantikan.pka }}</p>
                                    <div class="mt-3 flex -space-x-1.5">
                                        <span v-for="n in 4" :key="n" class="size-5 rounded-full bg-[#EA580C] ring-2 ring-[#FFF3E8]" :style="{ opacity: 1 - n * 0.15 }"></span>
                                    </div>
                                </div>
                            </template>
                        </KadSeksyen>
                    </nav>

                    <KandunganBahagian v-else-if="seksyen === 'bahagian'" v-bind="isi" />
                    <KandunganPengguna v-else-if="seksyen === 'pengguna'" v-bind="isi"
                        laluan="/pengurusan" :parameter="{ seksyen: 'pengguna' }" />
                    <KandunganLantikan v-else-if="seksyen === 'lantikan'" v-bind="isi" />
                    <KandunganSurat v-else-if="seksyen === 'surat'" v-bind="isi" />
                </section>
            </template>
        </div>
    </AppLayout>
</template>
