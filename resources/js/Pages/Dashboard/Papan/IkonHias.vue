<script setup>
/**
 * Ikon berkilat gaya 3D: jubin bergradien + sorotan cahaya + bayang berwarna.
 * ikon: objek ikon FontAwesome (cth. faUsers), atau teks pendek (inisial).
 */
import { computed } from 'vue'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'

const props = defineProps({
    ikon: { type: [Object, String], required: true },
    tema: { type: String, default: 'ungu' },
    saiz: { type: Number, default: 44 },
    bulat: { type: Boolean, default: false },
})

const TEMA = {
    ungu: ['#A78BFA', '#5B21B6', 'rgba(91,33,182,.55)'],
    merah: ['#FDA4AF', '#E11D48', 'rgba(225,29,72,.5)'],
    kuning: ['#FDE68A', '#F59E0B', 'rgba(245,158,11,.55)'],
    biru: ['#7DD3FC', '#2563EB', 'rgba(37,99,235,.5)'],
    hijau: ['#6EE7B7', '#059669', 'rgba(5,150,105,.5)'],
    jambu: ['#F9A8D4', '#DB2777', 'rgba(219,39,119,.5)'],
    gelap: ['#6D5BA8', '#24124F', 'rgba(36,18,79,.6)'],
}
const gaya = computed(() => {
    const [a, b, bayang] = TEMA[props.tema] ?? TEMA.ungu
    return {
        width: `${props.saiz}px`,
        height: `${props.saiz}px`,
        background: `linear-gradient(145deg, ${a} 0%, ${b} 100%)`,
        boxShadow: `inset 0 -${props.saiz / 12}px ${props.saiz / 6}px rgba(0,0,0,.18), inset 0 ${props.saiz / 16}px ${props.saiz / 8}px rgba(255,255,255,.55), 0 ${props.saiz / 4}px ${props.saiz / 2.4}px -${props.saiz / 5}px ${bayang}`,
        borderRadius: props.bulat ? '9999px' : `${props.saiz * 0.32}px`,
    }
})
</script>

<template>
    <span class="ikon-hias relative inline-grid place-items-center shrink-0 overflow-hidden" :style="gaya" aria-hidden="true">
        <span class="absolute left-[16%] right-[16%] top-[7%] h-[36%] rounded-full bg-gradient-to-b from-white/70 to-white/0"></span>
        <FontAwesomeIcon v-if="typeof ikon === 'object'" :icon="ikon" class="relative text-white drop-shadow-[0_2px_2px_rgba(0,0,0,.25)]"
            :style="{ fontSize: `${saiz * 0.42}px` }" />
        <span v-else class="relative font-semibold text-white drop-shadow-[0_1px_1px_rgba(0,0,0,.3)]" :style="{ fontSize: `${saiz * 0.32}px` }">{{ ikon }}</span>
    </span>
</template>
