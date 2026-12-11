<script setup>
/**
 * Status satu baris (ikon + label) yang membuka kad butiran terapung bila dihover / difokus / ditekan.
 * Kad di-Teleport ke <body> supaya tidak terpotong oleh jadual, dan muncul dari arah status.
 */
import { nextTick, onBeforeUnmount, ref, useId } from 'vue'

const props = defineProps({
    jenis: { type: String, required: true }, // 'hijau' | 'ungu' | 'oren'
    tajuk: { type: String, required: true }, // cth. 'Selesai'
    ringkas: { type: String, default: '' }, // teks kelabu sebaris
    butiran: { type: Array, default: () => [] }, // [{ label, nilai }]
})

// Heroicons solid 24
const IKON = {
    hijau: 'M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z',
    ungu: 'M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25ZM12.75 6a.75.75 0 0 0-1.5 0v6c0 .414.336.75.75.75h4.5a.75.75 0 0 0 0-1.5h-3.75V6Z',
    oren: 'M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003ZM12 8.25a.75.75 0 0 1 .75.75v3.75a.75.75 0 0 1-1.5 0V9a.75.75 0 0 1 .75-.75Zm0 8.25a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Z',
}

const id = useId()
const butang = ref(null)
const buka = ref(false)
const kedudukan = ref({ top: 0, left: 0, atas: false })
let pemasa = null

const letak = () => {
    const r = butang.value?.getBoundingClientRect()
    if (!r) return
    const atas = r.bottom + 200 > window.innerHeight // tiada ruang di bawah -> buka ke atas
    kedudukan.value = { top: atas ? r.top - 8 : r.bottom + 8, left: r.left + r.width / 2, atas }
}
const tunjuk = async () => {
    clearTimeout(pemasa)
    letak()
    buka.value = true
    await nextTick()
    window.addEventListener('scroll', tutupSegera, { passive: true, capture: true })
    window.addEventListener('resize', tutupSegera)
}
const tutupSegera = () => {
    clearTimeout(pemasa)
    buka.value = false
    window.removeEventListener('scroll', tutupSegera, { capture: true })
    window.removeEventListener('resize', tutupSegera)
}
const kekalBuka = () => clearTimeout(pemasa)
const tutupLewat = () => { clearTimeout(pemasa); pemasa = setTimeout(tutupSegera, 120) }
const masukTetikus = (e) => { if (e.pointerType === 'mouse') { clearTimeout(pemasa); pemasa = setTimeout(tunjuk, 120) } }
const keluarTetikus = (e) => { if (e.pointerType === 'mouse') tutupLewat() }
const togol = () => (buka.value ? tutupSegera() : tunjuk())
const kekunci = (e) => { if (e.key === 'Escape') tutupSegera() }

onBeforeUnmount(tutupSegera)
</script>

<template>
    <button ref="butang" type="button" :class="['status', jenis, { buka }]" :aria-expanded="buka"
        :aria-describedby="buka ? id : undefined" @pointerenter="masukTetikus" @pointerleave="keluarTetikus"
        @click="togol" @focus="tunjuk" @blur="tutupLewat" @keydown="kekunci">
        <span class="ikon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" clip-rule="evenodd" :d="IKON[jenis]" /></svg>
        </span>
        <span class="tajuk">{{ tajuk }}</span>
        <span v-if="ringkas" class="ringkas">{{ ringkas }}</span>
    </button>

    <Teleport to="body">
        <Transition name="kad">
            <div v-if="buka" :id="id" role="tooltip" :class="['kad-butiran', jenis, { atas: kedudukan.atas }]"
                :style="{ top: `${kedudukan.top}px`, left: `${kedudukan.left}px` }"
                @pointerenter="kekalBuka" @pointerleave="tutupLewat">
                <div class="kepala">
                    <span class="ikon-besar" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" clip-rule="evenodd" :d="IKON[jenis]" /></svg>
                    </span>
                    <p class="text-[15px] font-semibold tracking-[-0.01em] text-[#1C1A22]">{{ tajuk }}</p>
                </div>
                <dl class="senarai">
                    <div v-for="b in butiran" :key="b.label" class="baris">
                        <dt>{{ b.label }}</dt>
                        <dd>{{ b.nilai }}</dd>
                    </div>
                </dl>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
/* ---------- Status sebaris ---------- */
.status {
    display: inline-flex; align-items: center; gap: 7px; max-width: 100%; height: 32px; padding: 0 10px 0 6px;
    border-radius: 999px; white-space: nowrap; font-size: 13px; color: #1C1A22;
    transition: background-color .2s cubic-bezier(.2, 0, 0, 1), box-shadow .2s cubic-bezier(.2, 0, 0, 1);
}
.status:hover, .status.buka { background: var(--lembut); box-shadow: inset 0 0 0 1px var(--garis); }
.status:active { transform: scale(.97); }
.status:focus-visible { outline: 2px solid var(--warna); outline-offset: 2px; }
.ikon { display: grid; place-items: center; width: 20px; height: 20px; color: var(--warna); }
.ikon svg { width: 18px; height: 18px; transition: transform .25s cubic-bezier(.2, 0, 0, 1); }
.status:hover .ikon svg, .status.buka .ikon svg { transform: scale(1.12); }
.tajuk { font-weight: 600; letter-spacing: -0.01em; }
.ringkas { overflow: hidden; text-overflow: ellipsis; font-size: 12px; color: #6B6675; }

/* ---------- Kad butiran terapung ---------- */
.kad-butiran {
    position: fixed; z-index: 60; width: 248px; padding: 6px; transform: translateX(-50%);
    border-radius: 18px; background: #fff;
    box-shadow: 0 0 0 1px rgba(0, 0, 0, .06), 0 2px 4px rgba(28, 26, 34, .05), 0 18px 36px -18px rgba(60, 35, 130, .35);
    transform-origin: top center;
}
.kad-butiran.atas { transform: translate(-50%, -100%); transform-origin: bottom center; }
.kepala { display: flex; align-items: center; gap: 10px; padding: 8px 8px 10px; }
.ikon-besar {
    display: grid; place-items: center; width: 34px; height: 34px; border-radius: 10px;
    background: var(--lembut); color: var(--warna);
}
.ikon-besar svg { width: 20px; height: 20px; }
/* Senarai berkumpulan: radius 12 = 18 - padding 6 (sepusat) */
.senarai { border-radius: 12px; background: #F7F6F9; }
.baris { padding: 8px 10px; }
.baris + .baris { box-shadow: inset 0 0.5px 0 #E6E3EA; }
.baris dt { font-size: 11px; font-weight: 500; color: #6B6675; }
.baris dd { margin-top: 1px; font-size: 13px; line-height: 1.4; color: #1C1A22; white-space: normal; }

.kad-enter-active, .kad-leave-active { transition: opacity .18s cubic-bezier(.2, 0, 0, 1), scale .18s cubic-bezier(.2, 0, 0, 1), filter .18s ease; }
.kad-leave-active { transition-duration: .12s; }
.kad-enter-from, .kad-leave-to { opacity: 0; scale: .96; filter: blur(2px); }

.hijau { --warna: #16A34A; --lembut: #ECF8F0; --garis: #D3EEDC; }
.ungu { --warna: #7A3FD1; --lembut: #F3EEFC; --garis: #E2D6F7; }
.oren { --warna: #EA580C; --lembut: #FFF3E8; --garis: #F8DCC3; }

@media (prefers-reduced-motion: reduce) {
    .status, .ikon svg, .kad-enter-active, .kad-leave-active { transition: none; }
}
</style>
