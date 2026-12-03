<script setup>
/**
 * Modal "bottom sheet" untuk paparan mobile (Android & iOS).
 *
 * - Di-Teleport ke <body> supaya tidak terperangkap dalam overflow/transform induk.
 * - Kunci scroll halaman dengan cara position:fixed (cara yang berfungsi di iOS Safari;
 *   overflow:hidden pada body sahaja tidak cukup di iOS).
 * - Tutup dengan: butang X, ketik latar, tarik ke bawah pada pemegang, atau Escape.
 * - Ruang selamat (notch / home indicator) melalui env(safe-area-inset-bottom).
 */
import { onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps({
    buka: { type: Boolean, default: false },
    tajuk: { type: String, default: '' },
    penuh: { type: Boolean, default: false }, // hampir skrin penuh (cth. baca e-mel)
})
const emit = defineEmits(['tutup'])

const tutup = () => emit('tutup')

// ---- Kunci scroll halaman (iOS-safe) ----
let scrollAsal = 0
const kunciScroll = () => {
    scrollAsal = window.scrollY
    Object.assign(document.body.style, {
        position: 'fixed', top: `-${scrollAsal}px`, left: '0', right: '0', width: '100%', overflow: 'hidden',
    })
}
const bukaKunciScroll = () => {
    Object.assign(document.body.style, { position: '', top: '', left: '', right: '', width: '', overflow: '' })
    window.scrollTo(0, scrollAsal)
}

const tekanKekunci = (e) => { if (e.key === 'Escape') tutup() }

watch(() => props.buka, (buka) => {
    if (buka) {
        kunciScroll()
        window.addEventListener('keydown', tekanKekunci)
    } else {
        bukaKunciScroll()
        window.removeEventListener('keydown', tekanKekunci)
        tarikY.value = 0
    }
})

onBeforeUnmount(() => {
    if (props.buka) bukaKunciScroll()
    window.removeEventListener('keydown', tekanKekunci)
})

// ---- Tarik ke bawah untuk tutup (pada pemegang/tajuk sahaja, supaya kandungan masih boleh scroll) ----
const tarikY = ref(0)
let mulaY = null
const mulaTarik = (e) => { mulaY = e.touches[0].clientY }
const gerakTarik = (e) => {
    if (mulaY === null) return
    tarikY.value = Math.max(0, e.touches[0].clientY - mulaY)
}
const tamatTarik = () => {
    if (tarikY.value > 90) tutup()
    tarikY.value = 0
    mulaY = null
}
</script>

<template>
    <Teleport to="body">
        <Transition enter-from-class="opacity-0" leave-to-class="opacity-0"
            enter-active-class="transition-opacity duration-200" leave-active-class="transition-opacity duration-200">
            <div v-if="buka" class="fixed inset-0 z-[60] bg-[#0b1a33]/45 backdrop-blur-[2px]" @click="tutup"></div>
        </Transition>

        <Transition enter-from-class="translate-y-full" leave-to-class="translate-y-full"
            enter-active-class="transition-transform duration-300 ease-out"
            leave-active-class="transition-transform duration-200 ease-in">
            <section v-if="buka" role="dialog" aria-modal="true" :aria-label="tajuk"
                class="fixed inset-x-0 bottom-0 z-[61] mx-auto flex w-full max-w-md flex-col rounded-t-[28px] bg-white font-jakarta text-[#0e1e3b] shadow-[0_-10px_40px_rgba(11,26,51,0.25)]"
                :class="penuh ? 'h-[92vh] h-[92dvh]' : 'max-h-[85vh] max-h-[85dvh]'"
                :style="tarikY ? { transform: `translateY(${tarikY}px)`, transition: 'none' } : null">

                <!-- Pemegang + tajuk (kawasan tarik) -->
                <header class="shrink-0 touch-none px-5 pb-3 pt-2.5" @touchstart.passive="mulaTarik"
                    @touchmove.passive="gerakTarik" @touchend="tamatTarik" @touchcancel="tamatTarik">
                    <span class="mx-auto block h-1.5 w-10 rounded-full bg-[#dfe6f1]"></span>
                    <div class="mt-3 flex items-center justify-between gap-3">
                        <h2 class="min-w-0 truncate text-[17px] font-bold">{{ tajuk }}</h2>
                        <button type="button" aria-label="Tutup" @click="tutup"
                            class="grid size-9 shrink-0 place-items-center rounded-full bg-[#f1f4f9] text-[18px] leading-none text-[#5a6a85] active:scale-95">
                            &times;
                        </button>
                    </div>
                </header>

                <!-- Kandungan: scroll sendiri, tidak bocor ke halaman -->
                <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 [-webkit-overflow-scrolling:touch]"
                    :class="penuh ? 'flex flex-col' : ''"
                    style="padding-bottom: max(env(safe-area-inset-bottom), 20px)">
                    <slot />
                </div>
            </section>
        </Transition>
    </Teleport>
</template>
