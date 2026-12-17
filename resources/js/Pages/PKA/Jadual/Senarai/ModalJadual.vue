<script setup>
/**
 * Modal "Lihat": borang rasmi jadual bertugas (Lampiran A harian / B mingguan) bagi bahagian & aras jadual itu.
 * Borang = /pka/jadual/cetak/pratonton (sama dengan halaman cetak & PDF). Baris pegawai ini diserlahkan.
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { isMingguan, labelBulan, tambahBulan } from './format'

const props = defineProps({
    jadual: { type: Object, required: true }, // baris senarai: { jenis, tarikh, tarikh_mula, aras, bahagian, bahagian_id, pegawai }
})
const emit = defineEmits(['tutup'])

const LEBAR_A4 = 830 // dikecilkan ikut lebar modal // lebar halaman pratonton (210mm + ruang)

const jenis = ref(isMingguan(props.jadual) ? 'mingguan' : 'harian')
const bulan = ref(String((isMingguan(props.jadual) ? props.jadual.tarikh_mula : props.jadual.tarikh) ?? '').slice(0, 7))

const query = computed(() => new URLSearchParams({
    bulan: bulan.value, bahagian: props.jadual.bahagian_id ?? '', aras: props.jadual.aras ?? '', jenis: jenis.value,
}).toString())
const urlBorang = computed(() => `/pka/jadual/cetak/pratonton?${query.value}`)
const urlPdf = computed(() => `/pka/jadual/cetak/pdf?${query.value}`)
const pilihanJenis = [{ kunci: 'harian', label: 'Harian (Lampiran A)' }, { kunci: 'mingguan', label: 'Mingguan (Lampiran B)' }]

// ---------------- Bingkai: kecilkan halaman A4 ikut lebar modal ----------------
const pentas = ref(null)
const iframe = ref(null)
const memuat = ref(true)
const skala = ref(1)
const tinggi = ref(1123)

const ukur = () => {
    const w = pentas.value?.clientWidth ?? LEBAR_A4
    skala.value = Math.min(1, (w - 32) / LEBAR_A4)
}
const serlahPegawai = (doc) => {
    const nama = props.jadual.pegawai?.name?.trim().toLowerCase()
    if (!nama) return
    doc.querySelectorAll('td').forEach((td) => {
        if (!td.textContent.toLowerCase().includes(nama)) return
        const tr = td.closest('tr')
        tr.style.background = '#F3EEFC'
        tr.style.boxShadow = 'inset 3px 0 0 #7A3FD1'
    })
}
const siap = () => {
    try {
        const doc = iframe.value.contentDocument
        tinggi.value = doc.documentElement.scrollHeight
        serlahPegawai(doc)
    } catch { /* abaikan: dokumen tidak boleh dibaca */ }
    memuat.value = false
}
watch(urlBorang, () => { memuat.value = true })

let pemerhati
onMounted(() => {
    ukur()
    pemerhati = new ResizeObserver(ukur)
    pentas.value && pemerhati.observe(pentas.value)
})

// ---------------- Tutup: Esc, latar, butang. Fokus & skrol dikawal ----------------
const butangTutup = ref(null)
const fokusAsal = document.activeElement
const tutup = () => emit('tutup')
const kekunci = (e) => { if (e.key === 'Escape') tutup() }
document.addEventListener('keydown', kekunci)
document.body.style.overflow = 'hidden'
nextTick(() => butangTutup.value?.focus())
onBeforeUnmount(() => {
    pemerhati?.disconnect()
    document.removeEventListener('keydown', kekunci)
    document.body.style.overflow = ''
    fokusAsal?.focus?.()
})
</script>

<template>
    <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-6" role="dialog" aria-modal="true"
        :aria-label="`Borang jadual bertugas ${jadual.pegawai?.name ?? ''}`">
        <div class="latar absolute inset-0" @click="tutup"></div>

        <section class="kad relative flex w-full max-w-[720px] max-h-[86vh] flex-col overflow-hidden rounded-t-[24px] sm:rounded-[24px]">
            <!-- Kawalan -->
            <div class="flex flex-wrap items-center gap-2 px-4 py-3">
                <div class="segmen" role="tablist" aria-label="Jenis lampiran">
                    <button v-for="j in pilihanJenis" :key="j.kunci" type="button" role="tab" :aria-selected="jenis === j.kunci"
                        @click="jenis = j.kunci" :class="['segmen-item', { aktif: jenis === j.kunci }]">{{ j.label }}</button>
                </div>
                <div class="ml-auto flex items-center butang-putih p-0.5">
                    <button type="button" class="butang-bulat" @click="bulan = tambahBulan(bulan, -1)" aria-label="Bulan sebelum">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                        </svg>
                    </button>
                    <p class=" text-center text-[15px] font-medium capitalize text-[#1C1A22]" aria-live="polite">{{ labelBulan(bulan) }}</p>
                    <button type="button" class="butang-bulat" @click="bulan = tambahBulan(bulan, 1)" aria-label="Bulan seterusnya">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </button>
                </div>
                <button ref="butangTutup" type="button" @click="tutup" aria-label="Tutup" class="butang-bulat ml-1">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Borang A4 -->
            <div ref="pentas" class="pentas relative min-h-0 flex-1 overflow-y-auto">
                <div class="mx-auto" :style="{ width: `${LEBAR_A4 * skala}px`, height: `${tinggi * skala}px` }">
                    <iframe ref="iframe" :src="urlBorang" title="Borang jadual bertugas" scrolling="no" @load="siap"
                        :class="['bingkai', { muat: memuat }]"
                        :style="{ width: `${LEBAR_A4}px`, height: `${tinggi}px`, transform: `scale(${skala})` }"></iframe>
                </div>
                <div v-if="memuat" class="absolute inset-0 grid place-items-center" aria-live="polite">
                    <span class="pemutar" aria-label="Memuatkan borang"></span>
                </div>
            </div>

            <!-- Kaki -->
            <footer class="flex items-center gap-2 border-t border-white/50 px-4 py-2.5">
                <p class="hidden sm:flex items-center gap-2 text-[13px] text-[#6B6675]">
                    <span class="h-3 w-4 rounded-[3px] border-l-[3px] border-[#7A3FD1] bg-[#F3EEFC]"></span>Baris pegawai ini
                </p>
                <a :href="urlPdf" class="ml-auto inline-flex h-10 items-center gap-1.5 rounded-full px-4 text-[14px] font-medium butang-merah hover:bg-[#F3EEFC]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Muat turun PDF
                </a>
                <!-- <button type="button" @click="tutup" class="inline-flex h-10 items-center rounded-full bg-[#7A3FD1] px-5 text-[14px] font-medium text-white hover:bg-[#6B33C2]">Tutup</button> -->
            </footer>
        </section>
    </div>
</template>

<style scoped>
/* Kaca: latar kabur di belakang, panel lut sinar dengan tepi cerah */
.latar {
    background: rgba(28, 26, 34, .28); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px);
    animation: pudar .2s ease-out both;
}
.kad {
    background: rgba(255, 255, 255, .62);
    backdrop-filter: blur(30px) saturate(180%); -webkit-backdrop-filter: blur(30px) saturate(180%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .8), 0 0 0 1px rgba(255, 255, 255, .55), 0 30px 60px -30px rgba(28, 26, 34, .5);
    animation: naik .3s cubic-bezier(.2, 0, 0, 1) both;
}
@keyframes pudar { from { opacity: 0; } }
@keyframes naik { from { opacity: 0; transform: translateY(16px) scale(.98); } }

/* Pentas kelabu seperti meja: kertas A4 di atasnya */
.pentas { background: rgba(229, 231, 235, .55); padding: 0 0 8px; }
.bingkai { display: block; border: 0; transform-origin: top left; transition: opacity .25s ease; }
.bingkai.muat { opacity: 0; }
.pemutar {
    width: 28px; height: 28px; border-radius: 999px;
    border: 2.5px solid rgba(122, 63, 209, .2); border-top-color: #7A3FD1; animation: pusing .7s linear infinite;
}
@keyframes pusing { to { transform: rotate(360deg); } }

.segmen { display: inline-flex; gap: 2px; padding: 2px; border-radius: 10px; background: rgba(120, 110, 140, .12); }
.segmen-item {
    min-height: 34px; padding: 0 14px; border-radius: 8px; font-size: 13px; font-weight: 500; color: #3A3546; white-space: nowrap;
    transition: background-color .2s cubic-bezier(.2, 0, 0, 1), color .2s ease, box-shadow .2s ease;
}
.segmen-item:hover { color: #1C1A22; }
.segmen-item.aktif { background: #fff; color: #1C1A22; box-shadow: 0 1px 2px rgba(28, 26, 34, .12); }
.butang-bulat { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 999px; color: #6B6675; }
.butang-bulat:hover { background: rgba(255, 255, 255, .7); color: #1C1A22; }
.segmen-item:focus-visible, .butang-bulat:focus-visible { outline: 2px solid #7A3FD1; outline-offset: 2px; }

@media (prefers-reduced-transparency: reduce) {
    .kad { background: #fff; backdrop-filter: none; -webkit-backdrop-filter: none; }
    .latar { backdrop-filter: none; -webkit-backdrop-filter: none; }
}
@media (prefers-reduced-motion: reduce) {
    .latar, .kad { animation: none; }
    .bingkai, .segmen-item { transition: none; }
}
</style>
