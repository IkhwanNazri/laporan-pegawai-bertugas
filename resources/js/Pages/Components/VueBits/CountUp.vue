<script setup>
/**
 * CountUp gaya Vue Bits: nombor mengira naik dari `dari` ke `ke`.
 * Tanpa pakej tambahan (requestAnimationFrame). Hormati prefers-reduced-motion.
 */
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'

const props = defineProps({
    ke: { type: Number, required: true },
    dari: { type: Number, default: 0 },
    tempoh: { type: Number, default: 1100 }, // ms
    tunda: { type: Number, default: 0 }, // ms
})

const format = new Intl.NumberFormat('ms-MY')
const papar = ref(format.format(props.dari))
let raf = 0
let masa = 0

const jalan = (dari, ke) => {
    cancelAnimationFrame(raf)
    clearTimeout(masa)
    if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches || dari === ke) {
        papar.value = format.format(ke)
        return
    }
    masa = setTimeout(() => {
        const mula = performance.now()
        const langkah = (t) => {
            const p = Math.min(1, (t - mula) / props.tempoh)
            const e = 1 - Math.pow(1 - p, 4) // ease-out quart
            papar.value = format.format(Math.round(dari + (ke - dari) * e))
            if (p < 1) raf = requestAnimationFrame(langkah)
        }
        raf = requestAnimationFrame(langkah)
    }, props.tunda)
}

onMounted(() => jalan(props.dari, props.ke))
watch(() => props.ke, (baru, lama) => jalan(lama, baru))
onBeforeUnmount(() => { cancelAnimationFrame(raf); clearTimeout(masa) })
</script>

<template>
    <span class="tabular-nums">{{ papar }}</span>
</template>
