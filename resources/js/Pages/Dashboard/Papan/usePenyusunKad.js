/**
 * Susun kad papan pemuka (seret & lepas / papan kekunci) dan arkib kad.
 * Susunan disimpan per pengguna di pelayan (POST /dashboard/susunan).
 * PapanPemuka.vue memanggil sediakanPenyusunKad(); BekasKad.vue memanggil usePenyusunKad().
 */
import { computed, inject, onMounted, provide, reactive, ref } from 'vue'

const KUNCI = Symbol('penyusunKad')
export const usePenyusunKad = () => inject(KUNCI)

export const WIDGET_UTAMA = { kapsul: 'col-span-12 lg:col-span-8', jubin: 'col-span-12 lg:col-span-4', jadual: 'col-span-12 lg:col-span-8', tolok: 'col-span-12 lg:col-span-4' }
const NAMA_WIDGET = { kapsul: 'Tugasan minggu ini', jubin: 'Ringkasan minggu', jadual: 'Senarai', tolok: 'Kemajuan', kalender: 'Kalendar', panel: 'Senarai sisi', peringatan: 'Peringatan' }
export const KUNCI_STAT = 'stat:'
export const KUNCI_KAD = 'kad:'
const LEBAR_KAD_KECIL = 'col-span-12 sm:col-span-6 xl:col-span-3'

// Ikut simpanan; kunci yang tiada lagi dibuang, kunci baharu ditambah di hujung
const gabung = (simpanan, asal) => {
    const ada = (simpanan ?? []).filter(k => asal.includes(k))
    return [...ada, ...asal.filter(k => !ada.includes(k))]
}

// props: { papan, kadSendiri, susunan } dari PapanPemuka; adaTolok: () => boolean
export const sediakanPenyusunKad = (props, adaTolok) => {
    const kadTersuai = (w) => props.kadSendiri.find(k => KUNCI_KAD + k.id === w)
    const lebarKad = (w) => (w.startsWith(KUNCI_STAT) || w.startsWith(KUNCI_KAD) ? LEBAR_KAD_KECIL : WIDGET_UTAMA[w])
    const namaKad = (w) => (w.startsWith(KUNCI_STAT) ? w.slice(KUNCI_STAT.length) : w.startsWith(KUNCI_KAD) ? (kadTersuai(w)?.tajuk ?? 'Kad') : NAMA_WIDGET[w])

    const lalai = () => ({
        utama: [
            ...props.papan.statistik.map(k => KUNCI_STAT + k.tajuk),
            ...Object.keys(WIDGET_UTAMA).filter(w => w !== 'tolok' || adaTolok()),
            ...props.kadSendiri.map(k => KUNCI_KAD + k.id),
        ],
        sisi: ['kalender', 'panel', 'peringatan'],
    })

    // Simpanan versi lama: statistik & widget dalam senarai berasingan
    const simpananUtama = (() => {
        const u = props.susunan?.utama
        if (!u || u.some(k => k.startsWith(KUNCI_STAT))) return u
        return [...(props.susunan.statistik ?? []).map(t => KUNCI_STAT + t), ...u]
    })()
    const asal = lalai()
    const susunan = reactive({
        utama: gabung(simpananUtama, asal.utama).filter(w => !w.startsWith(KUNCI_STAT) || props.papan.statistik.some(k => KUNCI_STAT + k.tajuk === w)),
        sisi: gabung(props.susunan?.sisi, asal.sisi),
    })

    // ---------------- Arkib: kad disorok, boleh dipulihkan bila-bila masa ----------------
    const semuaKunci = () => [...susunan.utama, ...susunan.sisi]
    const arkib = ref((props.susunan?.arkib ?? []).filter(k => semuaKunci().includes(k)))
    const papar = computed(() => ({
        utama: susunan.utama.filter(w => !arkib.value.includes(w)),
        sisi: susunan.sisi.filter(w => !arkib.value.includes(w)),
    }))
    const bukaArkib = ref(false)

    // Kedudukan kad statistik antara kad statistik yang kelihatan (0 = kad ungu penuh)
    const indeksStat = (w) => susunan.utama.filter(x => x.startsWith(KUNCI_STAT) && !arkib.value.includes(x)).indexOf(w)

    // ---------------- Simpan ke pelayan ----------------
    const modSusun = ref(false)
    const togolSusun = () => { modSusun.value = !modSusun.value }
    const adaSuai = ref(!!props.susunan)
    const statusSimpan = ref('')
    let tangguhSimpan
    const hantarSusunan = (data) => {
        clearTimeout(tangguhSimpan)
        tangguhSimpan = setTimeout(() => {
            window.axios.post('/dashboard/susunan', { susunan: data })
                .then(() => { statusSimpan.value = data ? 'Susunan disimpan' : 'Susunan asal dipulihkan'; setTimeout(() => { statusSimpan.value = '' }, 2200) })
                .catch(() => { statusSimpan.value = 'Gagal menyimpan susunan' })
        }, 350)
    }
    const simpan = () => { adaSuai.value = true; hantarSusunan({ utama: [...susunan.utama], sisi: [...susunan.sisi], arkib: [...arkib.value] }) }
    const setSemula = () => {
        const l = lalai()
        susunan.utama = l.utama
        susunan.sisi = l.sisi
        arkib.value = []
        adaSuai.value = false
        hantarSusunan(null)
    }

    const arkibkan = (w) => { arkib.value = [...arkib.value, w]; simpan() }
    const pulihkan = (w) => { arkib.value = arkib.value.filter(k => k !== w); simpan(); if (!arkib.value.length) bukaArkib.value = false }

    // ---------------- Seret & lepas ----------------
    const seret = ref(null) // { grup, kunci }
    const mulaSeret = (grup, kunci, e) => {
        if (!modSusun.value) { e.preventDefault(); return }
        seret.value = { grup, kunci }
        e.dataTransfer.effectAllowed = 'move'
        e.dataTransfer.setData('text/plain', kunci)
    }
    // Susun semula secara langsung semasa melintasi kad lain dalam kumpulan sama
    const atasKad = (grup, kunci, e) => {
        if (seret.value?.grup !== grup) return
        e.preventDefault()
        e.dataTransfer.dropEffect = 'move'
        if (seret.value.kunci === kunci) return
        const senarai = susunan[grup]
        const dari = senarai.indexOf(seret.value.kunci)
        const ke = senarai.indexOf(kunci)
        senarai.splice(ke, 0, senarai.splice(dari, 1)[0])
    }
    const tamatSeret = () => { if (seret.value) { seret.value = null; simpan() } }

    // Papan kekunci dalam mod susun: anak panah alih kad ke depan / belakang (langkau kad diarkib)
    const kekunci = (grup, kunci, e) => {
        const arah = { ArrowLeft: -1, ArrowUp: -1, ArrowRight: 1, ArrowDown: 1 }[e.key]
        if (!arah) return
        e.preventDefault()
        const senarai = susunan[grup]
        const i = senarai.indexOf(kunci)
        let j = i + arah
        while (j >= 0 && j < senarai.length && arkib.value.includes(senarai[j])) j += arah
        if (j < 0 || j >= senarai.length) return
        senarai.splice(j, 0, senarai.splice(i, 1)[0])
        simpan()
    }

    // Animasi masuk hanya semasa halaman pertama dibuka (bukan semasa susun / arkib)
    const kurangGerak = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
    const sudahMasuk = ref(kurangGerak)
    onMounted(() => { setTimeout(() => { sudahMasuk.value = true }, 1400) })

    const penyusun = {
        papar, arkib, bukaArkib, arkibkan, pulihkan, indeksStat, kadTersuai, lebarKad, namaKad,
        modSusun, togolSusun, adaSuai, statusSimpan, setSemula,
        seret, mulaSeret, atasKad, tamatSeret, kekunci, sudahMasuk,
    }
    provide(KUNCI, penyusun)
    return penyusun
}
