<script setup>
/**
 * Sel "Tindakan lanjut" dalam senarai laporan PKA, ikut status_pengesahan:
 * dalam_proses / menunggu_pka -> butang Hantar ke PPKJ
 * dihantar_ppkj / dihantar   -> Menunggu PPKJ
 * disahkan                    -> ulasan PPKJ + pilih tindakan PKA + Sahkan
 * menunggu_tindakan_user / ditolak -> Belum bertindak
 * selesai                     -> Selesai + tindakan PKA
 */
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import StatusTindakan from './StatusTindakan.vue'

const props = defineProps({
    laporan: { type: Object, required: true },
})
const emit = defineEmits(['hantar-ppkj'])

const PILIHAN_TINDAKAN = [
    // `nilai` mesti sama dengan senarai `in:` dalam LaporanPkaController::selesaikanLaporan
    { nilai: 'Tiada', label: 'Tiada' },
    { nilai: 'Belum', label: 'Belum' },
    { nilai: 'Selesai', label: 'Selesai' },
]

const status = computed(() => props.laporan.status_pengesahan)
const ada = (...senarai) => senarai.includes(status.value)

const borang = useForm({ status_tindakan_pka: '' })
const sahkan = () => borang.patch(`/pka/laporan/${props.laporan.id}/selesai`, { preserveScroll: true })

// Butiran kad terapung untuk laporan selesai
const butiranSelesai = computed(() => [
    { label: 'Tindakan PKA', nilai: ayat(props.laporan.status_tindakan_pka) },
    ...(props.laporan.ulasan_ppkj ? [{ label: 'Ulasan PPKJ', nilai: props.laporan.ulasan_ppkj }] : []),
])

// 'Sudah Bertindak' -> 'Sudah bertindak'
const ayat = (teks) => (teks ? teks.charAt(0).toUpperCase() + teks.slice(1).toLowerCase() : '-')
</script>

<template>
    <div class="sel-tindakan">
        <!-- Perlu dihantar ke PPKJ -->
        <button v-if="ada('dalam_proses', 'menunggu_pka')" type="button" class="butang-utama"
            @click="emit('hantar-ppkj', laporan.id)">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path
                    d="M3.478 2.404a.75.75 0 0 0-.926.941l2.432 7.905H13.5a.75.75 0 0 1 0 1.5H4.984l-2.432 7.905a.75.75 0 0 0 .926.94 60.519 60.519 0 0 0 18.445-8.986.75.75 0 0 0 0-1.218A60.517 60.517 0 0 0 3.478 2.404Z" />
            </svg>
            Hantar ke PPKJ
        </button>

        <!-- Menunggu PPKJ -->
        <StatusTindakan v-else-if="ada('dihantar_ppkj', 'dihantar')" jenis="ungu" tajuk="Menunggu PPKJ"
            ringkas="Pengesahan" :butiran="[{ label: 'Status', nilai: 'Dihantar kepada PPKJ untuk pengesahan' }, { label: 'Seterusnya', nilai: 'PPKJ semak dan beri ulasan' }]" />

        <!-- Disahkan PPKJ: PKA pilih tindakan -->
        <form v-else-if="ada('disahkan')" class="space-y-2.5 text-left" @submit.prevent="sahkan">
            <div v-if="laporan.ulasan_ppkj" class="ulasan">
                <p class="text-[11px] font-semibold text-[#6B6675]">Ulasan PPKJ</p>
                <p class="mt-0.5 text-[13px] leading-snug text-[#1C1A22]">{{ laporan.ulasan_ppkj }}</p>
            </div>
            <div>
                <p :id="`tindakan-${laporan.id}`" class="mb-1 text-[11px] font-semibold text-[#6B6675]">Tindakan PKA</p>
                <div class="segmen" role="radiogroup" :aria-labelledby="`tindakan-${laporan.id}`">
                    <button v-for="p in PILIHAN_TINDAKAN" :key="p.nilai" type="button" role="radio"
                        :aria-checked="borang.status_tindakan_pka === p.nilai" :title="p.nilai"
                        :class="['segmen-item', { aktif: borang.status_tindakan_pka === p.nilai }]"
                        @click="borang.status_tindakan_pka = p.nilai">{{ p.label }}</button>
                </div>
            </div>
            <button type="submit" class="butang-utama w-full justify-center"
                :disabled="!borang.status_tindakan_pka || borang.processing">
                {{ borang.processing ? 'Menyimpan…' : 'Sahkan tindakan' }}
            </button>
            <p v-if="borang.errors.status_tindakan_pka" class="text-[12px] text-[#B42318]">{{
                borang.errors.status_tindakan_pka }}</p>
        </form>

        <!-- Dikembalikan kepada pegawai -->
        <StatusTindakan v-else-if="ada('menunggu_tindakan_user', 'ditolak')" jenis="oren" tajuk="Belum bertindak"
            ringkas="Pegawai" :butiran="[{ label: 'Status', nilai: 'Dikembalikan kepada pegawai bertugas' }, { label: 'Seterusnya', nilai: 'Pegawai kemas kini laporan dan hantar semula' }]" />

        <!-- Selesai -->
        <StatusTindakan v-else-if="ada('selesai')" jenis="hijau" tajuk="Selesai"
            :ringkas="ayat(laporan.status_tindakan_pka)" :butiran="butiranSelesai" />
    </div>
</template>

<style scoped>
.sel-tindakan { min-width: 12rem; max-width: 16rem; margin: 0 auto; text-align: center; }


/* Ulasan PPKJ: garis tepi nipis, bukan kad dalam kad */
.ulasan { padding: 2px 0 2px 10px; border-left: 2px solid #DCCDEA; }

/* Kawalan bersegmen ala iOS */
.segmen { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2px; padding: 2px; border-radius: 9px; background: #F1EFF4; }
.segmen-item {
    min-height: 30px; border-radius: 7px; font-size: 12px; font-weight: 500; color: #3A3546;
    transition: background-color .15s ease, color .15s ease, box-shadow .15s ease;
}
.segmen-item:hover { color: #1C1A22; }
.segmen-item.aktif { background: #fff; color: #1C1A22; box-shadow: 0 1px 2px rgba(28, 26, 34, .12); }

.butang-utama {
    display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 14px; border-radius: 999px;
    background: #7A3FD1; color: #fff; font-size: 13px; font-weight: 500;
    transition: background-color .15s ease, transform .1s ease, opacity .15s ease;
}
.butang-utama:hover:not(:disabled) { background: #6B33C2; }
.butang-utama:active:not(:disabled) { transform: scale(.97); }
.butang-utama:disabled { opacity: .4; cursor: not-allowed; }
.segmen-item:focus-visible, .butang-utama:focus-visible { outline: 2px solid #7A3FD1; outline-offset: 2px; }

@media (prefers-reduced-motion: reduce) {
    .segmen-item, .butang-utama { transition: none; }
}
</style>
