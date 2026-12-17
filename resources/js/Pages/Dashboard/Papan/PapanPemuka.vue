<script setup>
/**
 * Papan pemuka desktop (semua peranan). Data: DashboardController -> App\Services\PapanPemuka.
 *
 *  ┌ Tajuk + salam + butang (KepalaPapan) ───────────────┐ ┌ Panel kanan ─────┐
 *  │ 4 kad statistik (kad pertama penuh ungu)            │ │ Kalendar          │
 *  │ Carta kapsul minggu ini      │ Ringkasan minggu      │ │ Senarai panel     │
 *  │ Jadual sorotan               │ Tolok kemajuan        │ │ Kad peringatan    │
 *  └─────────────────────────────────────────────────────┘ └──────────────────┘
 *
 * Setiap kad dibalut BekasKad (seret, arkib). Logik susunan: usePenyusunKad.js. Gaya: papan-pemuka.css.
 */
import { computed } from 'vue'
import KadTersuai from '../../Tetapan/KadTersuai.vue'
import BekasKad from './BekasKad.vue'
import KadKapsul from './KadKapsul.vue'
import KadPeringatan from './KadPeringatan.vue'
import KadRingkasan from './KadRingkasan.vue'
import KadSorotan from './KadSorotan.vue'
import KadStatistik from './KadStatistik.vue'
import KadTolok from './KadTolok.vue'
import KalenderMini from './KalenderMini.vue'
import KepalaPapan from './KepalaPapan.vue'
import PanelSenarai from './PanelSenarai.vue'
import { KUNCI_KAD, KUNCI_STAT, sediakanPenyusunKad } from './usePenyusunKad'
import { kiraTolok } from './utiliti'
import './papan-pemuka.css'

const props = defineProps({
    papan: { type: Object, required: true },
    user: { type: Object, required: true },
    susunan: { type: Object, default: null }, // susunan kad yang disimpan pengguna
    kadSendiri: { type: Array, default: () => [] }, // kad tersuai dari Tetapan (PKA & Admin)
    kadDipadam: { type: Array, default: () => [] }, // kad tersuai yang dipadam (soft delete)
})

const tolok = computed(() => kiraTolok(props.papan.statistik))
const { papar, modSusun, adaSuai, statusSimpan, setSemula, lebarKad, kadTersuai, indeksStat } =
    sediakanPenyusunKad(props, () => !!tolok.value)

const kadStat = (w) => props.papan.statistik.find(s => KUNCI_STAT + s.tajuk === w)
</script>

<template>
    <div class="papan-pemuka pb-2 text-[#1E1B3A] dark:text-[#EEEBFA]">
        <div
            class="grid 2xl:grid-cols-[minmax(0,1fr)_340px] gap-5 bentuk-bekas bg-white/40 p-5 lg:p-6 ring-1 ring-white/70 dark:ring-white/[.06] shadow-[0_30px_80px_-40px_rgba(60,35,130,.45),inset_0_1px_0_rgba(255,255,255,.8)]">

            <!-- =================== UTAMA =================== -->
            <div class="min-w-0 space-y-5">
                <KepalaPapan :user="user" />

                <!-- Mod susun: petunjuk -->
                <p v-if="modSusun" role="status"
                    class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-2xl bg-[#4B2E91]/10 ring-1 ring-[#7C4DFF]/30 px-4 py-2.5 text-[13px] text-[#3B2275] dark:text-[#DDD6FE]">
                    <span><strong>Mod susun:</strong> seret mana-mana kad ke atas, bawah, kiri atau kanan. Klik
                        <strong>Siap</strong> bila selesai.</span>
                    <button v-if="adaSuai" type="button" @click="setSemula" class="font-medium underline">Set semula
                        susunan</button>
                </p>
                <p v-else-if="statusSimpan" role="status" aria-live="polite"
                    class="text-[12px] font-medium text-[#1F7A4D] px-1">{{ statusSimpan }}</p>

                <!-- Semua kad dalam satu grid: boleh dialih ke mana-mana kedudukan -->
                <TransitionGroup tag="div" move-class="transition-transform duration-300"
                    class="grid grid-cols-12 grid-flow-row-dense gap-4">
                    <BekasKad v-for="(w, ki) in papar.utama" :key="w" :kunci="w" grup="utama" :indeks="ki"
                        :kelas="lebarKad(w)">
                        <KadStatistik v-if="w.startsWith(KUNCI_STAT)" :kad="kadStat(w)" :indeks="indeksStat(w)" />
                        <template v-else-if="w.startsWith(KUNCI_KAD)">
                            <KadTersuai v-if="kadTersuai(w)" :kad="kadTersuai(w)" />
                        </template>
                        <KadKapsul v-else-if="w === 'kapsul'" :kalender="papan.kalender" />
                        <KadRingkasan v-else-if="w === 'jubin'" :sorotan="papan.sorotan" />
                        <KadSorotan v-else-if="w === 'jadual'" :sorotan="papan.sorotan" :peranan="user.role" />
                        <KadTolok v-else-if="w === 'tolok'" :tolok="tolok" />
                    </BekasKad>
                </TransitionGroup>
            </div>

            <!-- =================== PANEL KANAN (boleh diseret) =================== -->
            <aside class="bentuk-kad bg-[#EDE7FB]/40 dark:bg-white/[.02] ring-1 ring-white/70 dark:ring-white/[.06] p-5">
                <TransitionGroup tag="div" move-class="transition-transform duration-300" class="flex flex-col gap-5">
                    <BekasKad v-for="(w, ki) in papar.sisi" :key="w" :kunci="w" grup="sisi" :indeks="ki + 4">
                        <section v-if="w === 'kalender'" aria-label="Kalendar tugasan"
                            class="bentuk-kad bg-white/75 dark:bg-[#1A1826] ring-1 ring-white/80 dark:ring-white/[.06] p-5">
                            <KalenderMini :acara="papan.kalender" />
                        </section>
                        <PanelSenarai v-else-if="w === 'panel'" :panel="papan.panel" />
                        <KadPeringatan v-else-if="w === 'peringatan'" :peringatan="papan.peringatan" />
                    </BekasKad>
                </TransitionGroup>
            </aside>
        </div>
    </div>
</template>
