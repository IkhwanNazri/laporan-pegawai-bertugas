<script setup>
/**
 * Notifikasi tindakan gaya "Dynamic Island" (desktop, semua peranan).
 * Muncul setiap kali pelayan memulangkan mesej flash (simpan / cipta / kemas kini / padam):
 * pil hitam kecil di atas tengah -> kembang dengan ikon & mesej -> kecut -> hilang.
 * Dipasang sekali secara global dalam app.js.
 */
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useIsMobile } from '../../composables/useIsMobile.js'

const TEMPOH_KEMBANG = 3200

const page = usePage()
const isMobile = useIsMobile()
const aktif = computed(() => !!page.props.auth?.user && !isMobile.value)

const keadaan = ref('tutup') // tutup | pil | kembang
const notis = ref(null) // { jenis: 'berjaya' | 'ralat', mesej }
let pemasa = []
const kosongkan = () => { pemasa.forEach(clearTimeout); pemasa = [] }
const nanti = (ms, fn) => pemasa.push(setTimeout(fn, ms))

// Mesej ralat kadangkala mengandungi HTML (cth. nama pegawai bertebal): papar sebagai teks biasa
const teksBiasa = (html) => {
    const el = document.createElement('div')
    el.innerHTML = String(html ?? '')
    return (el.textContent ?? '').replace(/\s+/g, ' ').trim()
}

// Desktop: letak island di ruang kosong sebelah kiri header supaya tidak menutup pil nama/peranan
const kedudukan = ref(null) // { kiri, lebar } atau null = tengah
const kiraKedudukan = () => {
    const main = document.querySelector('main')
    const header = main?.querySelector('header')
    const kumpulan = header ? [...header.children].find(el => el.getBoundingClientRect().width > 0) : null
    if (!main || !kumpulan) { kedudukan.value = null; return }
    const kiri = main.getBoundingClientRect().left + 32
    const kanan = kumpulan.getBoundingClientRect().left - 16
    kedudukan.value = kanan - kiri >= 240 ? { kiri, lebar: Math.min(520, kanan - kiri) } : null
}

const paparkan = (jenis, mesej) => {
    kosongkan()
    kiraKedudukan()
    notis.value = { jenis, mesej: teksBiasa(mesej) }
    keadaan.value = 'pil'
    nanti(320, () => { keadaan.value = 'kembang' })
    nanti(320 + TEMPOH_KEMBANG + (jenis === 'ralat' ? 1500 : 0), tutup)
}
const tutup = () => {
    kosongkan()
    keadaan.value = 'pil'
    nanti(420, () => { keadaan.value = 'tutup' })
}

// Objek flash baharu dihantar pada setiap respons Inertia
watch(() => page.props.flash, (f) => {
    if (!aktif.value || !f) return
    if (f.error) paparkan('ralat', f.error)
    else if (f.success) paparkan('berjaya', f.success)
}, { immediate: true })

onBeforeUnmount(kosongkan)
</script>

<template>
    <div v-if="aktif" class="pointer-events-none fixed inset-x-0 top-3 z-[100] flex"
        :class="kedudukan ? 'justify-start' : 'justify-center'"
        :style="kedudukan ? { paddingLeft: `${kedudukan.kiri}px` } : null" aria-live="polite" role="status">
        <button v-show="keadaan !== 'tutup'" type="button" @click="tutup" :aria-label="notis?.mesej" :style="kedudukan ? { '--lebar-maks': `${kedudukan.lebar}px` } : null"
            :class="['island pointer-events-auto relative overflow-hidden bg-black text-left text-white',
                keadaan === 'kembang' ? 'island-kembang' : 'island-pil']">
            <span v-if="notis" :class="['flex h-full items-center gap-3 pl-2.5 pr-5 transition-opacity duration-200', keadaan === 'kembang' ? 'opacity-100 delay-150' : 'opacity-0']">
                <span :class="['grid w-9 h-9 shrink-0 place-items-center rounded-full', notis.jenis === 'ralat' ? 'bg-[#ff453a]' : 'bg-[#30d158]']" aria-hidden="true">
                    <svg v-if="notis.jenis === 'ralat'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                </span>
                <span class="min-w-0">
                    <span class="block text-[11px] font-medium text-white/55">{{ notis.jenis === 'ralat' ? 'Tidak berjaya' : 'Berjaya' }}</span>
                    <span class="block text-[13.5px] font-medium leading-snug line-clamp-2">{{ notis.mesej }}</span>
                </span>
            </span>
        </button>
    </div>
</template>

<style scoped>
.island {
    box-shadow: 0 14px 34px rgba(0, 0, 0, .35);
    transition: width .45s cubic-bezier(.32, .72, 0, 1), height .45s cubic-bezier(.32, .72, 0, 1), border-radius .45s cubic-bezier(.32, .72, 0, 1);
}
.island-pil { width: 126px; height: 34px; border-radius: 999px; }
.island-kembang { width: min(var(--lebar-maks, 520px), calc(100vw - 32px)); height: 64px; border-radius: 32px; }
@media (prefers-reduced-motion: reduce) {
    .island { transition: none; }
}
</style>
