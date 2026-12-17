/**
 * Susun kad papan pemuka (seret & lepas / papan kekunci), arkib dan padam kad.
 * Padam: kad tersuai di-soft delete di pelayan (props.kadDipadam); kad terbina disimpan dalam
 * susunan.padam. Kedua-dua muncul dalam senarai "Kad dipadam" dan boleh dikembalikan;
 * kad tersuai juga boleh dipadam kekal dari situ.
 * Susunan disimpan per pengguna di pelayan (POST /dashboard/susunan).
 * PapanPemuka.vue memanggil sediakanPenyusunKad(); BekasKad.vue memanggil usePenyusunKad().
 */
import { computed, inject, onMounted, provide, reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { useSahkan } from '../../../composables/useSahkan.js'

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

// props: { papan, kadSendiri, kadDipadam, susunan } dari PapanPemuka; adaTolok: () => boolean
export const sediakanPenyusunKad = (props, adaTolok) => {
    const kadTersuai = (w) => props.kadSendiri.find(k => KUNCI_KAD + k.id === w)
    const lebarKad = (w) => (w.startsWith(KUNCI_STAT) || w.startsWith(KUNCI_KAD) ? LEBAR_KAD_KECIL : WIDGET_UTAMA[w])
    const kadTersuaiDipadam = (w) => props.kadDipadam.find(k => KUNCI_KAD + k.id === w)
    const namaKad = (w) => (w.startsWith(KUNCI_STAT) ? w.slice(KUNCI_STAT.length)
        : w.startsWith(KUNCI_KAD) ? ((kadTersuai(w) ?? kadTersuaiDipadam(w))?.tajuk ?? 'Kad') : NAMA_WIDGET[w])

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
    // Kad terbina yang dipadam pengguna: dibuang terus dari susunan
    // Hanya kunci yang masih wujud (cth. kad statistik yang ditukar tajuk dibuang)
    const dipadamTerbina = ref((props.susunan?.padam ?? []).filter(k => asal.utama.includes(k) || asal.sisi.includes(k)))
    // Senarai "Kad dipadam": kad tersuai (dari pelayan, terbaru dahulu) + kad terbina
    const senaraiDipadam = computed(() => [...props.kadDipadam.map(k => KUNCI_KAD + k.id), ...dipadamTerbina.value])
    const bukaPadam = ref(false)
    const susunan = reactive({
        utama: gabung(simpananUtama, asal.utama)
            .filter(w => !w.startsWith(KUNCI_STAT) || props.papan.statistik.some(k => KUNCI_STAT + k.tajuk === w))
            .filter(w => !dipadamTerbina.value.includes(w)),
        sisi: gabung(props.susunan?.sisi, asal.sisi).filter(w => !dipadamTerbina.value.includes(w)),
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
    const simpan = () => { adaSuai.value = true; hantarSusunan({ utama: [...susunan.utama], sisi: [...susunan.sisi], arkib: [...arkib.value], padam: [...dipadamTerbina.value] }) }
    const setSemula = () => {
        const l = lalai()
        susunan.utama = l.utama
        susunan.sisi = l.sisi
        arkib.value = []
        dipadamTerbina.value = []
        bukaPadam.value = false
        adaSuai.value = false
        hantarSusunan(null)
    }

    const arkibkan = (w) => { arkib.value = [...arkib.value, w]; simpan() }
    const pulihkan = (w) => { arkib.value = arkib.value.filter(k => k !== w); simpan(); if (!arkib.value.length) bukaArkib.value = false }

    // ---------------- Padam ----------------
    const { sahkan } = useSahkan()
    const buangDariSusunan = (w) => {
        susunan.utama = susunan.utama.filter(k => k !== w)
        susunan.sisi = susunan.sisi.filter(k => k !== w)
        arkib.value = arkib.value.filter(k => k !== w)
        if (!arkib.value.length) bukaArkib.value = false
    }
    const padamKad = async (w) => {
        const tersuai = kadTersuai(w)
        const ok = await sahkan({
            tajuk: `Padam kad "${namaKad(w)}"?`,
            mesej: tersuai
                ? 'Kad ini akan dibuang dari papan pemuka. Ia boleh dikembalikan atau dipadam kekal melalui senarai "Kad dipadam".'
                : 'Kad ini akan dibuang dari papan pemuka. Ia boleh dikembalikan melalui senarai "Kad dipadam".',
            butang: 'Padam',
            bahaya: true,
        })
        if (!ok) return
        if (tersuai) {
            router.delete(`/tetapan/kad/${tersuai.id}`, {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => { buangDariSusunan(w); simpan() },
            })
            return
        }
        dipadamTerbina.value = [...dipadamTerbina.value, w]
        buangDariSusunan(w)
        simpan()
    }
    const tutupJikaKosong = () => { if (!senaraiDipadam.value.length) bukaPadam.value = false }
    // Kembalikan kad ke hujung kumpulan asalnya (kad tersuai sentiasa dalam kumpulan utama)
    const kembalikan = (w) => {
        const tambah = () => {
            const grup = lalai().sisi.includes(w) ? 'sisi' : 'utama'
            if (!susunan[grup].includes(w)) susunan[grup] = [...susunan[grup], w]
            tutupJikaKosong()
            simpan()
        }
        const tersuai = kadTersuaiDipadam(w)
        if (tersuai) {
            router.patch(`/tetapan/kad/${tersuai.id}/pulih`, {}, { preserveScroll: true, preserveState: true, onSuccess: tambah })
            return
        }
        dipadamTerbina.value = dipadamTerbina.value.filter(k => k !== w)
        tambah()
    }
    // Padam kekal: kad tersuai sahaja (kad terbina sentiasa boleh dikembalikan)
    const padamKekal = async (w) => {
        const tersuai = kadTersuaiDipadam(w)
        if (!tersuai) return
        const ok = await sahkan({
            tajuk: `Padam kekal kad "${tersuai.tajuk}"?`,
            mesej: 'Kad ini akan dipadam secara kekal dan tidak boleh dikembalikan lagi.',
            butang: 'Padam kekal',
            bahaya: true,
        })
        if (ok) router.delete(`/tetapan/kad/${tersuai.id}/kekal`, { preserveScroll: true, preserveState: true, onSuccess: tutupJikaKosong })
    }
    const bolehPadamKekal = (w) => !!kadTersuaiDipadam(w)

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
        papar, arkib, bukaArkib, arkibkan, pulihkan, padamKad, senaraiDipadam, bukaPadam, kembalikan, padamKekal, bolehPadamKekal, indeksStat, kadTersuai, lebarKad, namaKad,
        modSusun, togolSusun, adaSuai, statusSimpan, setSemula,
        seret, mulaSeret, atasKad, tamatSeret, kekunci, sudahMasuk,
    }
    provide(KUNCI, penyusun)
    return penyusun
}
