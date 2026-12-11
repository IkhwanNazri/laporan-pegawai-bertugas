/**
 * Kecilkan kertas A4 lampiran supaya muat dalam skrin (tiada skrol ke bawah).
 * Skrin < 1280px atau mod "saiz penuh": muat lebar sahaja.
 */
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'

const LEBAR_A4 = 794
const RUANG_BAWAH = 56

// Cari elemen terdekat yang boleh ditatal
const cariPenatal = (el) => {
    for (let n = el?.parentElement; n; n = n.parentElement) {
        const oy = getComputedStyle(n).overflowY
        if (oy === 'auto' || oy === 'scroll') return n
    }
    return document.scrollingElement || document.documentElement
}

export const useMuatKertas = (besarkan, sumberPerubahan) => {
    const pentasLampiran = ref(null)
    const kertasEl = ref(null)
    const skalaKertas = ref(1)
    const tinggiKertas = ref(null)

    const muatKertas = () => {
        const kotak = pentasLampiran.value
        const k = kertasEl.value
        if (!kotak || !k) return
        const skalaLebar = Math.min(1, (kotak.clientWidth - 24) / LEBAR_A4)
        if (besarkan.value || window.innerWidth < 1280) {
            skalaKertas.value = skalaLebar
            tinggiKertas.value = Math.ceil(k.offsetHeight * skalaLebar)
            return
        }
        const penatal = cariPenatal(kotak)
        const akar = penatal === document.documentElement || penatal === document.scrollingElement
        const atasPenatal = akar ? 0 : penatal.getBoundingClientRect().top
        const atas = kotak.getBoundingClientRect().top - atasPenatal + (penatal.scrollTop || 0)
        const tinggiTersedia = (akar ? window.innerHeight : penatal.clientHeight) - atas - RUANG_BAWAH
        const asal = k.offsetHeight
        const s = Math.max(0.3, Math.min(skalaLebar, tinggiTersedia / asal))
        skalaKertas.value = s
        tinggiKertas.value = Math.ceil(asal * s)
    }
    const muatKemudian = () => nextTick(() => { muatKertas(); setTimeout(muatKertas, 380) })

    let pemerhati = null
    onMounted(() => {
        muatKemudian()
        window.addEventListener('resize', muatKertas)
        if (window.ResizeObserver && pentasLampiran.value) {
            pemerhati = new ResizeObserver(() => muatKertas())
            pemerhati.observe(pentasLampiran.value)
        }
        document.fonts?.ready?.then(muatKertas)
    })
    onBeforeUnmount(() => {
        window.removeEventListener('resize', muatKertas)
        pemerhati?.disconnect()
    })
    watch(sumberPerubahan, muatKemudian)

    return { pentasLampiran, kertasEl, skalaKertas, tinggiKertas }
}
