<script setup>
/**
 * Butang ikon yang membuka menu pilihan (ganti <select>).
 * Titik ungu pada ikon = tapisan bukan nilai lalai. Papan kekunci: ↑ ↓ Home End, Enter pilih, Esc tutup.
 */
import { computed, nextTick, onBeforeUnmount, ref, useId } from 'vue'

const props = defineProps({
    label: { type: String, required: true }, // cth. 'Bahagian'
    ikon: { type: String, required: true }, // 'bangunan' | 'emel' | 'tapis'
    pilihan: { type: Array, required: true }, // [{ nilai, label }]
    lalai: { type: [String, Number], default: '' },
    warna: { type: String, default: '#7A3FD1' }, // warna ikon & titik tapisan aktif (ubah dalam Index.vue)
})
const nilai = defineModel({ type: [String, Number], default: '' })

// Heroicons SOLID 24px: salin nilai d="..." dari heroicons.com (tab Solid). Lebih satu <path>? gabung dengan ruang.
const IKON = {
    bangunan: 'M3 2.25a.75.75 0 0 0 0 1.5v16.5h-.75a.75.75 0 0 0 0 1.5H15v-18a.75.75 0 0 0 0-1.5H3ZM6.75 19.5v-2.25a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75v2.25a.75.75 0 0 1-.75.75h-3a.75.75 0 0 1-.75-.75ZM6 6.75A.75.75 0 0 1 6.75 6h.75a.75.75 0 0 1 0 1.5h-.75A.75.75 0 0 1 6 6.75ZM6.75 9a.75.75 0 0 0 0 1.5h.75a.75.75 0 0 0 0-1.5h-.75ZM6 12.75a.75.75 0 0 1 .75-.75h.75a.75.75 0 0 1 0 1.5h-.75a.75.75 0 0 1-.75-.75ZM10.5 6a.75.75 0 0 0 0 1.5h.75a.75.75 0 0 0 0-1.5h-.75Zm-.75 3.75A.75.75 0 0 1 10.5 9h.75a.75.75 0 0 1 0 1.5h-.75a.75.75 0 0 1-.75-.75ZM10.5 12a.75.75 0 0 0 0 1.5h.75a.75.75 0 0 0 0-1.5h-.75ZM16.5 6.75v15h5.25a.75.75 0 0 0 0-1.5H21v-12a.75.75 0 0 0 0-1.5h-4.5Zm1.5 4.5a.75.75 0 0 1 .75-.75h.008a.75.75 0 0 1 .75.75v.008a.75.75 0 0 1-.75.75h-.008a.75.75 0 0 1-.75-.75v-.008Zm.75 2.25a.75.75 0 0 0-.75.75v.008c0 .414.336.75.75.75h.008a.75.75 0 0 0 .75-.75v-.008a.75.75 0 0 0-.75-.75h-.008ZM18 17.25a.75.75 0 0 1 .75-.75h.008a.75.75 0 0 1 .75.75v.008a.75.75 0 0 1-.75.75h-.008a.75.75 0 0 1-.75-.75v-.008Z',
    emel: 'M1.5 8.67v8.58a3 3 0 0 0 3 3h15a3 3 0 0 0 3-3V8.67l-8.928 5.493a3 3 0 0 1-3.144 0L1.5 8.67Z M22.5 6.908V6.75a3 3 0 0 0-3-3h-15a3 3 0 0 0-3 3v.158l9.714 5.978a1.5 1.5 0 0 0 1.572 0L22.5 6.908Z',
    tapis: 'M3.792 2.938A49.069 49.069 0 0 1 12 2.25c2.797 0 5.54.236 8.209.688a1.857 1.857 0 0 1 1.541 1.836v1.044a3 3 0 0 1-.879 2.121l-6.182 6.182a1.5 1.5 0 0 0-.439 1.061v2.927a3 3 0 0 1-1.658 2.684l-1.757.878A.75.75 0 0 1 9.75 21v-5.818a1.5 1.5 0 0 0-.44-1.06L3.13 7.938a3 3 0 0 1-.879-2.121V4.774c0-.897.64-1.683 1.542-1.836Z',
}


const id = useId()
const buka = ref(false)
const akar = ref(null)
const butang = ref(null)
const senarai = ref(null)

const dipilih = computed(() => props.pilihan.find(p => p.nilai === nilai.value) ?? props.pilihan[0])
const aktif = computed(() => nilai.value !== props.lalai)
const tajuk = computed(() => `${props.label}: ${dipilih.value?.label ?? ''}`)

const item = () => [...(senarai.value?.querySelectorAll('[role=option]') ?? [])]
const fokusItem = (i) => { const s = item(); s[(i + s.length) % s.length]?.focus() }

const klikLuar = (e) => { if (!akar.value?.contains(e.target)) tutup(false) }
const bukaMenu = async () => {
    buka.value = true
    document.addEventListener('pointerdown', klikLuar)
    await nextTick()
    fokusItem(Math.max(0, props.pilihan.findIndex(p => p.nilai === nilai.value)))
}
const tutup = (kembaliKeButang = true) => {
    buka.value = false
    document.removeEventListener('pointerdown', klikLuar)
    if (kembaliKeButang) butang.value?.focus()
}
const togol = () => (buka.value ? tutup() : bukaMenu())
const pilih = (p) => { nilai.value = p.nilai; tutup() }

const kekunciMenu = (e) => {
    const i = item().indexOf(document.activeElement)
    const tindakan = {
        ArrowDown: () => fokusItem(i + 1),
        ArrowUp: () => fokusItem(i - 1),
        Home: () => fokusItem(0),
        End: () => fokusItem(-1),
        Escape: () => tutup(),
        Tab: () => tutup(false),
    }[e.key]
    if (!tindakan) return
    if (e.key !== 'Tab') e.preventDefault()
    tindakan()
}

onBeforeUnmount(() => document.removeEventListener('pointerdown', klikLuar))
</script>

<template>
    <div ref="akar" class="relative">
        <button ref="butang" type="button" :aria-label="tajuk" :title="tajuk" aria-haspopup="listbox"
            :aria-expanded="buka" :aria-controls="`${id}-menu`" @click="togol"
            @keydown.down.prevent="bukaMenu"
            :class="['butang-ikon-tapis', { aktif, buka }]" :style="{ '--warna': warna }">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" clip-rule="evenodd" :d="IKON[ikon]" />
            </svg>
            <span v-if="aktif" class="titik-aktif" aria-hidden="true"></span>
        </button>

        <Transition name="menu">
            <div v-if="buka" class="menu-ikon" @keydown="kekunciMenu">
                <p class="px-3 pb-1.5 pt-2 text-[12px] font-semibold text-[#6B6675]">{{ label }}</p>
                <ul :id="`${id}-menu`" ref="senarai" role="listbox" :aria-label="label"
                    class="max-h-72 overflow-y-auto">
                    <li v-for="p in pilihan" :key="p.nilai" role="option" tabindex="-1"
                        :aria-selected="p.nilai === nilai" @click="pilih(p)" @keydown.enter.prevent="pilih(p)"
                        @keydown.space.prevent="pilih(p)" :class="['menu-item', { dipilih: p.nilai === nilai }]">
                        <span class="min-w-0 flex-1 truncate">{{ p.label }}</span>
                        <svg v-if="p.nilai === nilai" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24"
                            stroke-width="2.25" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </li>
                </ul>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
/* Ikon sahaja: tiada latar & border. Warna dari prop `warna` (var --warna) */
.butang-ikon-tapis {
    position: relative; display: grid; place-items: center; width: 40px; height: 44px;
    color: var(--warna); transition: opacity .15s ease, transform .1s ease;
}
.butang-ikon-tapis:hover { opacity: .75; }
.butang-ikon-tapis:active { transform: scale(.92); }
.butang-ikon-tapis.buka { opacity: .6; }
.butang-ikon-tapis:focus-visible { outline: 2px solid var(--warna); outline-offset: 2px; border-radius: 10px; }
.titik-aktif {
    position: absolute; top: 7px; right: 4px; width: 8px; height: 8px; border-radius: 999px;
    background: var(--warna); box-shadow: 0 0 0 2px #fff;
}

.menu-ikon {
    position: absolute; right: 0; top: calc(100% + 8px); z-index: 40; width: 16rem; padding: 4px;
    border-radius: 14px; background: #fff; border: 1px solid #E6E3EA;
    box-shadow: 0 16px 32px -16px rgba(28, 26, 34, .25);
    transform-origin: top right;
}
.menu-item {
    display: flex; align-items: center; gap: 8px; min-height: 40px; padding: 0 10px; border-radius: 10px;
    font-size: 14px; color: #1C1A22; cursor: pointer; outline: none;
}
.menu-item:hover, .menu-item:focus-visible { background: #F3F1F6; }
.menu-item.dipilih { color: #7A3FD1; font-weight: 500; }

.menu-enter-active, .menu-leave-active { transition: opacity .14s ease, transform .14s ease; }
.menu-enter-from, .menu-leave-to { opacity: 0; transform: translateY(-4px) scale(.98); }
@media (prefers-reduced-motion: reduce) {
    .butang-ikon-tapis, .menu-enter-active, .menu-leave-active { transition: none; }
}
</style>
