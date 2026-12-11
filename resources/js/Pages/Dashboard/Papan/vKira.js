// v-kira: nombor mengira naik dari nilai lama ke nilai baharu (Intl ms-MY)
const kurangGerak = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
const formatKira = new Intl.NumberFormat('ms-MY')
const TEMPOH = 900

const animasiKira = (el, dari, ke) => {
    cancelAnimationFrame(el._kiraRaf)
    if (kurangGerak || dari === ke) { el.textContent = formatKira.format(ke); return }
    const mula = performance.now()
    const langkah = (t) => {
        const p = Math.min(1, (t - mula) / TEMPOH)
        const e = 1 - Math.pow(1 - p, 3) // ease-out cubic
        el.textContent = formatKira.format(Math.round(dari + (ke - dari) * e))
        if (p < 1) el._kiraRaf = requestAnimationFrame(langkah)
    }
    el._kiraRaf = requestAnimationFrame(langkah)
}

export const vKira = {
    mounted(el, { value }) { animasiKira(el, 0, Number(value) || 0) },
    updated(el, { value, oldValue }) { if (value !== oldValue) animasiKira(el, Number(oldValue) || 0, Number(value) || 0) },
    beforeUnmount(el) { cancelAnimationFrame(el._kiraRaf) },
}
