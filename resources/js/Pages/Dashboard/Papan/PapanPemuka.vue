<script setup>
/**
 * Papan pemuka desktop (semua peranan). Data: DashboardController -> App\Services\PapanPemuka.
 *
 *  ┌ Tajuk + salam + 2 butang ───────────────────────────┐ ┌ Panel kanan ─────┐
 *  │ 4 kad statistik (kad pertama penuh ungu)            │ │ Kalendar          │
 *  │ Carta kapsul minggu ini      │ 3 jubin warna         │ │ Senarai panel     │
 *  │ Jadual sorotan               │ Tolok kemajuan        │ │ Kad peringatan    │
 *  └─────────────────────────────────────────────────────┘ └──────────────────┘
 */
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import KalenderMini from './KalenderMini.vue'
import JalurMinggu from './JalurMinggu.vue'
import TolokSeparuh from './TolokSeparuh.vue'
import IkonHias from './IkonHias.vue'
import KadTersuai from '../../Tetapan/KadTersuai.vue'
import {
    faUsers, faCalendarDays, faFileLines, faHourglassHalf, faChartPie, faUserShield, faUserTie, faLayerGroup,
    faEnvelopeOpenText, faCircleCheck, faCalendarCheck, faListCheck, faBell, faClock, faChartColumn, faTriangleExclamation,
    faUserPlus, faClipboardList, faCalendarPlus, faPrint, faFileCircleCheck, faFloppyDisk, faArrowsUpDownLeftRight,
    faBoxArchive, faRotateLeft, faGear,
} from '@fortawesome/free-solid-svg-icons'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'

const props = defineProps({
    papan: { type: Object, required: true },
    user: { type: Object, required: true },
    susunan: { type: Object, default: null }, // susunan kad yang disimpan pengguna
    kadSendiri: { type: Array, default: () => [] }, // kad tersuai dari Tetapan (PKA & Admin)
})

const PERANAN = {
    superadmin: { label: 'Superadmin', utama: { label: 'Tambah pengguna', href: '/admin/pengguna/create', ikon: faUserPlus }, kedua: { label: 'Log audit', href: '/admin/log-audit', ikon: faClipboardList } },
    admin: { label: 'Admin', utama: { label: 'Lantik PKA', href: '/admin/lantikan/pka', ikon: faUserShield }, kedua: { label: 'Tetapkan aras', href: '/admin/bahagian', ikon: faLayerGroup } },
    pegawai_keselamatan_aras: { label: 'PKA', utama: { label: 'Jadual baharu', href: '/pka/jadual/pilihan', ikon: faCalendarPlus }, kedua: { label: 'Cetak jadual', href: '/pka/jadual/cetak', ikon: faPrint } },
    penolong_pegawai_keselamatan_jabatan: { label: 'PPKJ', utama: { label: 'Sahkan laporan', href: '/ppkj/pengesahan', ikon: faFileCircleCheck }, kedua: { label: 'Surat lantikan', href: '/surat-lantikan', ikon: faEnvelopeOpenText } },
    pegawai_bertugas: { label: 'Pegawai Bertugas', utama: { label: 'Jadual saya', href: '/user/jadual', ikon: faCalendarDays }, kedua: { label: 'Laporan saya', href: '/user/laporan', ikon: faFileLines } },
}
const peranan = computed(() => PERANAN[props.user.role] ?? PERANAN.pegawai_bertugas)

// Jam semasa (0-23, waktu Malaysia): sumber untuk salam & format 12 jam
const jamAngka = ref(0)
const salam = computed(() => {
    const h = jamAngka.value
    if (h >= 5 && h < 12) return 'Selamat pagi'
    if (h >= 12 && h < 14) return 'Selamat tengah hari'
    if (h >= 14 && h < 19) return 'Selamat petang'
    return 'Selamat malam'
})
// Nama penuh, huruf besar di awal setiap perkataan (bin/binti kekal huruf kecil)
const namaPenuh = computed(() => (props.user.name ?? '').toLowerCase()
    .replace(/(^|[\s@(])(\S)/g, (m, a, b) => a + b.toUpperCase())
    .replace(/\b(Bin|Binti|Bt|A\/L|A\/P)\b/g, w => w.toLowerCase()))
const namaPendek = computed(() => {
    const abaikan = ['bin', 'binti', 'bt', 'b.', 'a/l', 'a/p']
    const perkataan = (props.user.name ?? '').split(/\s+/).filter(p => p && !abaikan.includes(p.toLowerCase()))
    return perkataan.slice(0, perkataan[0]?.length <= 4 ? 2 : 1).join(' ').toLowerCase().replace(/\b\w/g, c => c.toUpperCase())
})
const tarikhHariIni = ref('')
const jam = ref('')
const ampm = ref('')
const saat = ref('')
const jamIso = ref('')
const kemasJam = () => {
    const kini = new Date()
    // hourCycle h23 supaya jam sentiasa 0-23, kemudian tukar sendiri ke format 12 jam
    const bahagian = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Kuala_Lumpur', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }).formatToParts(kini)
    const ambil = (t) => bahagian.find(b => b.type === t)?.value ?? '00'
    const h = Number(ambil('hour'))
    jamAngka.value = h
    jam.value = `${h % 12 || 12}:${ambil('minute')}` // 14:13 -> 2:13
    ampm.value = h < 12 ? 'AM' : 'PM'
    saat.value = `:${ambil('second')}`
    jamIso.value = kini.toISOString()
    tarikhHariIni.value = kini.toLocaleDateString('ms-MY', { timeZone: 'Asia/Kuala_Lumpur', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
}
kemasJam()
let pemasaJam
onMounted(() => { pemasaJam = setInterval(kemasJam, 1000) })
onUnmounted(() => clearInterval(pemasaJam))

const nombor = (n) => new Intl.NumberFormat('ms-MY').format(n ?? 0)
const sorotan = computed(() => props.papan.sorotan)
const adaTarikh = computed(() => sorotan.value.senarai.some(b => b.nilai))

// Julat minggu semasa (Isnin - Ahad) untuk carta kapsul
const julatMinggu = (() => {
    const kini = new Date()
    const isnin = new Date(kini); isnin.setDate(kini.getDate() - ((kini.getDay() + 6) % 7))
    const ahad = new Date(isnin); ahad.setDate(isnin.getDate() + 6)
    const f = (d, tahun) => d.toLocaleDateString('ms-MY', { day: '2-digit', month: '2-digit', ...(tahun && { year: 'numeric' }) })
    return `${f(isnin)} – ${f(ahad, true)}`
})()

const TEMA_AVATAR = ['ungu', 'jambu', 'kuning', 'biru']
const temaAvatar = (i) => TEMA_AVATAR[i % TEMA_AVATAR.length]

// Ikon & warna ikut tajuk kad statistik
const IKON_KAD = [
    [/pengguna/i, faUsers, 'biru'],
    [/menunggu/i, faHourglassHalf, 'kuning'],
    [/status/i, faChartPie, 'jambu'],
    [/pka/i, faUserShield, 'ungu'],
    [/ppkj/i, faUserTie, 'biru'],
    [/bahagian/i, faLayerGroup, 'kuning'],
    [/surat/i, faEnvelopeOpenText, 'jambu'],
    [/selesai/i, faCircleCheck, 'hijau'],
    [/akan datang/i, faCalendarCheck, 'hijau'],
    [/laporan/i, faFileLines, 'merah'],
    [/jadual|tugasan/i, faCalendarDays, 'ungu'],
]
const ikonKad = (tajuk, i) => {
    const [, ikon, tema] = IKON_KAD.find(([re]) => re.test(tajuk)) ?? [null, faChartColumn, 'ungu']
    return { ikon, tema: i === 0 ? 'kuning' : tema } // kad pertama (ungu penuh) guna ikon kuning
}
const NADA = {
    jaya: 'bg-[#E3F5EC] text-[#1F7A4D] dark:bg-emerald-500/15 dark:text-emerald-300',
    amaran: 'bg-[#FEF3C7] text-[#8A5A00] dark:bg-amber-500/15 dark:text-amber-300',
    bahaya: 'bg-[#FDE8E8] text-[#B42318] dark:bg-rose-500/15 dark:text-rose-300',
    info: 'bg-[#E4F0FB] text-[#1D5FA8] dark:bg-sky-500/15 dark:text-sky-300',
    neutral: 'bg-[#F1EFF6] text-[#6B6680] dark:text-[#8F8AA8]',
}

// Tiga jubin berwarna dari angka sorotan
const jubin = computed(() => [
    { nilai: sorotan.value.nilai, label: sorotan.value.unit, ikon: faListCheck, tema: 'ungu', bar: 'bg-[linear-gradient(90deg,#A78BFA,#5B21B6)]' },
    sorotan.value.naik && { nilai: sorotan.value.naik.nilai, label: sorotan.value.naik.label, ikon: faCircleCheck, tema: 'jambu', bar: 'bg-[linear-gradient(90deg,#F9A8D4,#DB2777)]' },
    sorotan.value.turun && { nilai: sorotan.value.turun.nilai, label: sorotan.value.turun.label, ikon: faClock, tema: 'kuning', bar: 'bg-[linear-gradient(90deg,#FDE68A,#F59E0B)]' },
].filter(Boolean).map((t, _, semua) => {
    // Bar: nisbah kepada nilai terbesar dalam senarai
    const maks = Math.max(1, ...semua.map(x => x.nilai))
    return { ...t, peratus: Math.round((t.nilai / maks) * 100) }
}))

// Jumlah tugasan minggu ini (dari acara kalendar, Isnin - Ahad)
const jumlahMinggu = computed(() => {
    const kini = new Date()
    const isnin = new Date(kini.getFullYear(), kini.getMonth(), kini.getDate() - ((kini.getDay() + 6) % 7))
    const ahad = new Date(isnin.getFullYear(), isnin.getMonth(), isnin.getDate() + 6)
    const k = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
    return props.papan.kalender.filter(a => a.tarikh >= k(isnin) && a.tarikh <= k(ahad)).length
})

// Tolok: kad donut terakhir; segmen "baik" didahulukan, "belum / menunggu" diakhirkan
const tolok = computed(() => {
    const kad = [...props.papan.statistik].reverse().find(k => k.carta === 'donut')
    if (!kad) return null
    const pasangan = kad.siri.label.map((l, i) => ({ l, n: kad.siri.nilai[i] }))
    const pangkat = (l) => (/selesai|disahkan|ada aras/i.test(l) ? 0 : /belum|menunggu/i.test(l) ? 2 : 1)
    pasangan.sort((a, b) => pangkat(a.l) - pangkat(b.l))
    return { tajuk: kad.tajuk, label: pasangan.map(p => p.l), nilai: pasangan.map(p => p.n), utama: (pasangan[0]?.l ?? 'selesai').toLowerCase() }
})


// =====================================================================
// SUSUN KAD (seret & lepas), disimpan per pengguna di pelayan
// =====================================================================
const WIDGET_UTAMA = { kapsul: 'col-span-12 lg:col-span-8', jubin: 'col-span-12 lg:col-span-4', jadual: 'col-span-12 lg:col-span-8', tolok: 'col-span-12 lg:col-span-4' }
const NAMA_WIDGET = { kapsul: 'Tugasan minggu ini', jubin: 'Ringkasan minggu', jadual: 'Senarai', tolok: 'Kemajuan', kalender: 'Kalendar', panel: 'Senarai sisi', peringatan: 'Peringatan' }
const KUNCI_STAT = 'stat:'
const KUNCI_KAD = 'kad:'
const kadTersuai = (w) => props.kadSendiri.find(k => KUNCI_KAD + k.id === w)

const lebarKad = (w) => (w.startsWith(KUNCI_STAT) || w.startsWith(KUNCI_KAD) ? 'col-span-12 sm:col-span-6 xl:col-span-3' : WIDGET_UTAMA[w])
const namaKad = (w) => (w.startsWith(KUNCI_STAT) ? w.slice(KUNCI_STAT.length) : w.startsWith(KUNCI_KAD) ? (kadTersuai(w)?.tajuk ?? 'Kad') : NAMA_WIDGET[w])
// Kad statistik untuk kunci "stat:<tajuk>"; i = kedudukan antara kad statistik (0 = kad ungu penuh)
const kadStat = (w) => {
    const k = props.papan.statistik.find(s => KUNCI_STAT + s.tajuk === w)
    const i = susunan.utama.filter(x => x.startsWith(KUNCI_STAT) && !arkib.value.includes(x)).indexOf(w)
    return { k, i }
}

const lalai = () => ({
    utama: [
        ...props.papan.statistik.map(k => KUNCI_STAT + k.tajuk),
        ...Object.keys(WIDGET_UTAMA).filter(w => w !== 'tolok' || tolok.value),
        ...props.kadSendiri.map(k => KUNCI_KAD + k.id),
    ],
    sisi: ['kalender', 'panel', 'peringatan'],
})
// Ikut simpanan; kunci yang tiada lagi dibuang, kunci baharu ditambah di hujung
const gabung = (simpanan, asal) => {
    const ada = (simpanan ?? []).filter(k => asal.includes(k))
    return [...ada, ...asal.filter(k => !ada.includes(k))]
}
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

// Arkib: kad disorok dari papan pemuka supaya tidak berserabut; boleh dipulihkan bila-bila masa
const semuaKunci = () => [...susunan.utama, ...susunan.sisi]
const arkib = ref((props.susunan?.arkib ?? []).filter(k => semuaKunci().includes(k)))
const papar = computed(() => ({
    utama: susunan.utama.filter(w => !arkib.value.includes(w)),
    sisi: susunan.sisi.filter(w => !arkib.value.includes(w)),
}))
const bukaArkib = ref(false)
const arkibkan = (w) => { arkib.value = [...arkib.value, w]; simpan() }
const pulihkan = (w) => { arkib.value = arkib.value.filter(k => k !== w); simpan(); if (!arkib.value.length) bukaArkib.value = false }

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
// Papan kekunci dalam mod susun: anak panah alih kad ke depan / belakang
const kekunci = (grup, kunci, e) => {
    const arah = { ArrowLeft: -1, ArrowUp: -1, ArrowRight: 1, ArrowDown: 1 }[e.key]
    if (!arah) return
    e.preventDefault()
    const senarai = susunan[grup]
    const i = senarai.indexOf(kunci)
    // Langkau kad yang diarkib (tidak kelihatan)
    let j = i + arah
    while (j >= 0 && j < senarai.length && arkib.value.includes(senarai[j])) j += arah
    if (j < 0 || j >= senarai.length) return
    senarai.splice(j, 0, senarai.splice(i, 1)[0])
    simpan()
}


// =====================================================================
// INTERAKSI (reka bentuk sahaja, tiada perubahan fungsi)
// =====================================================================
const kurangGerak = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
// Animasi masuk hanya semasa halaman pertama dibuka (bukan semasa susun / arkib)
const sudahMasuk = ref(kurangGerak)
onMounted(() => { setTimeout(() => { sudahMasuk.value = true }, 1400) })

// v-kira: nombor mengira naik dari nilai lama ke nilai baharu (Intl ms-MY)
const formatKira = new Intl.NumberFormat('ms-MY')
const animasiKira = (el, dari, ke) => {
    cancelAnimationFrame(el._kiraRaf)
    if (kurangGerak || dari === ke) { el.textContent = formatKira.format(ke); return }
    const mula = performance.now()
    const tempoh = 900
    const langkah = (t) => {
        const p = Math.min(1, (t - mula) / tempoh)
        const e = 1 - Math.pow(1 - p, 3) // ease-out cubic
        el.textContent = formatKira.format(Math.round(dari + (ke - dari) * e))
        if (p < 1) el._kiraRaf = requestAnimationFrame(langkah)
    }
    el._kiraRaf = requestAnimationFrame(langkah)
}
const vKira = {
    mounted(el, { value }) { animasiKira(el, 0, Number(value) || 0) },
    updated(el, { value, oldValue }) { if (value !== oldValue) animasiKira(el, Number(oldValue) || 0, Number(value) || 0) },
    beforeUnmount(el) { cancelAnimationFrame(el._kiraRaf) },
}

</script>

<template>
    <div class="pb-2 text-[#1E1B3A] dark:text-[#EEEBFA]">
        <div
            class="grid 2xl:grid-cols-[minmax(0,1fr)_340px] gap-5 bentuk-bekas bg-white/40 p-5 lg:p-6 ring-1 ring-white/70 dark:ring-white/[.06] shadow-[0_30px_80px_-40px_rgba(60,35,130,.45),inset_0_1px_0_rgba(255,255,255,.8)]">

            <!-- =================== UTAMA =================== -->
            <div class="min-w-0 space-y-5">

                <!-- Tajuk -->
                <header class="flex flex-wrap items-end justify-between gap-4 px-1 pt-1">
                    <div>
                        <p class="text-[17px] text-[#1E1B3A] dark:text-[#EEEBFA]">{{ salam }}, <span
                                class="sorot-nama font-semibold">{{
                                    namaPenuh }}</span></p>
                        <p class="mt-1 flex items-baseline gap-3">
                            <time :datetime="jamIso"
                                class="text-[40px] font-semibold tracking-tight leading-none tabular-nums">{{ jam
                                }}<span class="text-[20px] text-black dark:text-[#8F8AA8] ml-1">{{ ampm
                                    }}</span></time>
                            <span class="text-[15px] font-medium text-[#4A4566] dark:text-[#C9C4DE] capitalize">{{
                                tarikhHariIni }}</span>
                        </p>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <Link :href="peranan.utama.href" :aria-label="peranan.utama.label"
                            class="butang-ikon butang-ungu group/btn">
                            <FontAwesomeIcon :icon="peranan.utama.ikon" class="text-[17px]" />
                            <span class="tip" role="tooltip">{{ peranan.utama.label }}</span>
                        </Link>
                        <Link :href="peranan.kedua.href" :aria-label="peranan.kedua.label"
                            class="butang-ikon butang-kaca group/btn">
                            <FontAwesomeIcon :icon="peranan.kedua.ikon" class="text-[17px]" />
                            <span class="tip" role="tooltip">{{ peranan.kedua.label }}</span>
                        </Link>
                        <div v-if="arkib.length" class="relative">
                            <button type="button" @click="bukaArkib = !bukaArkib" :aria-expanded="bukaArkib"
                                aria-label="Kad diarkib" class="butang-ikon butang-kaca group/btn">
                                <FontAwesomeIcon :icon="faBoxArchive" class="text-[17px]" />
                                <span
                                    class="absolute -right-1 -top-1 min-w-[20px] h-5 px-1 grid place-items-center rounded-full bg-[#4B2E91] text-white text-[11px] font-semibold tabular-nums">{{
                                        arkib.length }}</span>
                                <span class="tip" role="tooltip">Kad diarkib</span>
                            </button>
                            <div v-if="bukaArkib"
                                class="absolute right-0 top-[calc(100%+10px)] z-50 w-72 rounded-3xl bg-white dark:bg-[#1A1826] p-3 shadow-[0_24px_60px_-20px_rgba(60,35,130,.55)] ring-1 ring-[#EDE7FB]">
                                <p
                                    class="px-2 pb-2 text-[12px] font-semibold uppercase tracking-wider text-[#8E89A6] dark:text-[#8F8AA8]">
                                    Kad diarkib</p>
                                <ul class="max-h-72 overflow-y-auto">
                                    <li v-for="w in arkib" :key="w"
                                        class="flex items-center justify-between gap-3 rounded-2xl px-2 py-2 hover:bg-[#F7F4FE] dark:hover:bg-white/5">
                                        <span class="min-w-0 truncate text-[13px] font-medium">{{ namaKad(w) }}</span>
                                        <button type="button" @click="pulihkan(w)"
                                            class="inline-flex shrink-0 items-center gap-1.5 h-8 px-3 rounded-full ring-1 ring-[#E1DBF2] dark:ring-white/[.06] text-[12px] font-medium text-[#4B2E91] dark:text-[#C4B5FD] hover:bg-white">
                                            <FontAwesomeIcon :icon="faRotateLeft" /> Pulihkan
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <Link v-if="['pegawai_keselamatan_aras', 'admin'].includes(user.role)" href="/tetapan"
                            aria-label="Tetapan kad" class="butang-ikon butang-kaca group/btn">
                            <FontAwesomeIcon :icon="faGear" class="text-[17px]" />
                            <span class="tip" role="tooltip">Tetapan kad</span>
                        </Link>
                        <button type="button" @click="togolSusun" :aria-pressed="modSusun"
                            :aria-label="modSusun ? 'Simpan susunan' : 'Susun kad'"
                            :class="['butang-ikon group/btn', modSusun ? 'butang-hijau' : 'butang-kaca']">
                            <FontAwesomeIcon :icon="modSusun ? faFloppyDisk : faArrowsUpDownLeftRight"
                                class="text-[17px]" />
                            <span class="tip" role="tooltip">{{ modSusun ? 'Simpan susunan' : 'Susun kad' }}</span>
                        </button>
                    </div>
                </header>

                <!-- Mod susun: petunjuk -->
                <p v-if="modSusun" role="status"
                    class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-2xl bg-[#4B2E91]/10 ring-1 ring-[#7C4DFF]/30 px-4 py-2.5 text-[13px] text-[#3B2275] dark:text-[#DDD6FE]">
                    <span><strong>Mod susun:</strong> seret mana-mana kad ke atas, bawah, kiri atau kanan. Klik
                        <strong>Siap</strong> bila selesai.</span>
                    <button v-if="adaSuai" type="button" @click="setSemula" class="font-medium underline">Set semula
                        susunan</button>
                </p>
                <p v-else-if="statusSimpan" role="status" aria-live="polite"
                    class="text-[12px] font-medium text-[#1F7A4D] px-1">{{ statusSimpan }}</p>

                <!-- Semua kad dalam satu grid: boleh dialih ke mana-mana kedudukan -->
                <TransitionGroup tag="div" move-class="transition-transform duration-300"
                    class="grid grid-cols-12 grid-flow-row-dense gap-4">
                    <div v-for="(w, ki) in papar.utama" :key="w" data-kad :draggable="modSusun" :style="{ '--k': ki }"
                        :tabindex="modSusun ? 0 : undefined"
                        :aria-label="modSusun ? `${namaKad(w)}: guna anak panah untuk alih` : undefined" :class="['group/kad relative bentuk-kad transition-[opacity,transform,box-shadow] duration-200', !sudahMasuk && 'kad-masuk', lebarKad(w),
                            modSusun && 'cursor-grab active:cursor-grabbing outline-dashed outline-2 outline-offset-4 outline-[#7C4DFF]/50 hover:outline-[#7C4DFF] focus-visible:outline-[#4B2E91] focus-visible:outline-[3px]',
                            seret?.kunci === w && 'opacity-40 scale-[.97]']" @dragstart="mulaSeret('utama', w, $event)"
                        @dragend="tamatSeret" @dragover="atasKad('utama', w, $event)" @drop.prevent
                        @keydown="modSusun && kekunci('utama', w, $event)">
                        <span v-if="modSusun"
                            class="absolute left-1/2 -translate-x-1/2 -top-2.5 z-30 flex items-center gap-1 h-5 px-2 rounded-full bg-[#4B2E91] text-white text-[10px] font-semibold shadow"
                            aria-hidden="true">
                            <svg class="w-3 h-2" viewBox="0 0 16 10" fill="currentColor">
                                <circle cx="3" cy="2.5" r="1.4" />
                                <circle cx="8" cy="2.5" r="1.4" />
                                <circle cx="13" cy="2.5" r="1.4" />
                                <circle cx="3" cy="7.5" r="1.4" />
                                <circle cx="8" cy="7.5" r="1.4" />
                                <circle cx="13" cy="7.5" r="1.4" />
                            </svg>
                            Seret
                        </span>
                        <button v-if="!modSusun" type="button" @click="arkibkan(w)"
                            :aria-label="`Arkibkan kad ${namaKad(w)}`"
                            class="absolute bottom-3 right-3 z-20 grid place-items-center w-8 h-8 rounded-full bg-white/90 dark:bg-[#1A1826] text-[#6B6680] dark:text-[#8F8AA8] ring-1 ring-[#E1DBF2] dark:ring-white/[.06] shadow-sm opacity-0 transition-opacity group-hover/kad:opacity-100 focus-visible:opacity-100 hover:text-[#4B2E91]">
                            <FontAwesomeIcon :icon="faBoxArchive" class="text-[13px]" />
                            <span class="tip" role="tooltip">Arkibkan</span>
                        </button>
                        <div :class="['h-full', modSusun && 'pointer-events-none select-none']">
                            <template v-if="w.startsWith('stat:')">
                                <template v-for="{ k, i } in [kadStat(w)]" :key="w">
                                    <component :is="k.href ? Link : 'article'" :href="k.href" draggable="false"
                                        :class="['group relative overflow-hidden bentuk-kad p-5 h-full block transition-transform',
                                            k.href && 'hover:-translate-y-0.5',
                                            i === 0 ? 'bg-[linear-gradient(150deg,#6D45D9_0%,#4B2E91_55%,#2B1A5C_100%)] dark:bg-[linear-gradient(150deg,#3A2A68_0%,#2A2050_55%,#1F1A36_100%)] dark:ring-1 dark:ring-[#8B5CF6]/25 dark:shadow-none text-white shadow-[0_22px_40px_-22px_rgba(75,46,145,.95)]' : 'kad-boleh-gelap bg-white/80 dark:bg-[#1A1826] ring-1 ring-white/80 dark:ring-white/[.06] shadow-[0_12px_30px_-22px_rgba(60,35,130,.4)] dark:shadow-none hover:text-white']">
                                        <span v-if="i === 0"
                                            class="pointer-events-none absolute -right-10 -top-16 w-48 h-48 rounded-full bg-[#7B5BD6]/45 blur-2xl"
                                            aria-hidden="true"></span>
                                        <div class="relative flex items-start justify-between gap-2">
                                            <IkonHias v-bind="ikonKad(k.tajuk, i)" :saiz="46" />
                                            <span
                                                :class="['panah-kad w-9 h-9 shrink-0 grid place-items-center rounded-full transition-colors',
                                                    i === 0 ? 'bg-white dark:bg-[#1A1826] text-[#4B2E91] dark:text-[#C4B5FD]' : 'ring-1 ring-[#1E1B3A] text-[#1E1B3A] dark:text-[#EEEBFA] group-hover:bg-white group-hover:text-[#4B2E91] group-hover:ring-white']"
                                                aria-hidden="true">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                                    stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
                                                </svg>
                                            </span>
                                        </div>
                                        <h2
                                            :class="['relative mt-4 text-[15px] font-medium', i === 0 ? 'text-white/90' : 'text-[#3A3556] dark:text-[#C9C4DE] group-hover:text-white/90']">
                                            {{ k.tajuk }}</h2>
                                        <p class="relative mt-1 flex items-baseline gap-2">
                                            <span v-kira="k.nilai"
                                                class="text-[40px] font-semibold leading-none tracking-tight tabular-nums">{{
                                                    nombor(k.nilai) }}</span>
                                            <span
                                                :class="['text-[13px]', i === 0 ? 'text-white/70' : 'text-[#9C97B3] dark:text-[#8F8AA8] group-hover:text-white/70']">{{
                                                    k.unit
                                                }}</span>
                                        </p>
                                        <p v-if="k.nota"
                                            :class="['nota-baris relative mt-4 flex min-w-0 items-center gap-2 whitespace-nowrap', i === 0 ? 'text-white/75' : 'text-[#8E89A6] dark:text-[#8F8AA8] group-hover:text-white/75']">
                                            <span
                                                :class="['inline-flex shrink-0 items-center gap-1 h-6 pl-1.5 pr-2 rounded-full text-[11px] font-semibold tabular-nums',
                                                    k.nota.arah === 'naik' ? 'nota-naik' : k.nota.arah === 'turun' ? 'nota-turun' : 'nota-sama',
                                                    i === 0 && 'nota-atas-ungu']">
                                                <svg v-if="k.nota.arah === 'naik'" class="w-3 h-3" fill="none"
                                                    viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                                                </svg>
                                                <svg v-else-if="k.nota.arah === 'turun'" class="w-3 h-3" fill="none"
                                                    viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                                </svg>
                                                {{ k.nota.nilai }}
                                            </span>
                                            <span class="sr-only">{{ k.nota.arah === 'naik' ? 'Meningkat' : k.nota.arah === 'turun' ? 'Menurun' : '' }}</span>
                                            <span class="nota-teks">{{ k.nota.teks }}</span>
                                        </p>
                                        <p v-else
                                            :class="['relative mt-4 text-[12px]', i === 0 ? 'text-white/60' : 'text-[#B4AFC8] dark:text-[#8F8AA8] group-hover:text-white/60']">
                                            Tiada perbandingan</p>
                                    </component>
                                </template>
                            </template>
                            <template v-else-if="w.startsWith('kad:')">
                                <KadTersuai v-if="kadTersuai(w)" :kad="kadTersuai(w)" />
                            </template>
                            <template v-else-if="w === 'kapsul'">
                                <section class="kad-oren h-full bentuk-kad p-5 text-white">
                                    <div class="relative flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <h2 class="text-[16px] font-semibold">Tugasan minggu ini</h2>
                                            <p class="mt-0.5 text-[12px] text-white/65">{{ julatMinggu }}</p>
                                        </div>
                                        <div class="text-right">
                                            <p v-kira="jumlahMinggu" class="text-[28px] font-semibold leading-none tabular-nums">{{
                                                nombor(jumlahMinggu) }}</p>
                                            <p class="mt-1 text-[11px] text-white/65">tugasan · 7 hari</p>
                                        </div>
                                    </div>
                                    <div class="relative mt-5">
                                        <JalurMinggu :acara="papan.kalender" />
                                    </div>
                                </section>
                            </template>
                            <template v-else-if="w === 'jubin'">
                                <section
                                    class="h-full bentuk-kad bg-white/80 dark:bg-[#1A1826] ring-1 ring-white/80 dark:ring-white/[.06] shadow-[0_12px_30px_-22px_rgba(60,35,130,.4)] dark:shadow-none p-5">
                                    <h2 class="text-[16px] font-semibold">Ringkasan minggu</h2>
                                    <p class="mt-0.5 text-[12px] text-[#9C97B3] dark:text-[#8F8AA8]">Status laporan
                                        tugasan minggu ini</p>
                                    <ul class="mt-4 space-y-3">
                                        <li v-for="(t, ti) in jubin" :key="t.label" :style="{ '--k': ti }"
                                            class="baris-geser flex items-center gap-3 rounded-2xl bg-white/70 dark:bg-[#1A1826] ring-1 ring-white dark:ring-white/[.06] p-3">
                                            <IkonHias :ikon="t.ikon" :tema="t.tema" :saiz="42" />
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-baseline justify-between gap-2">
                                                    <p
                                                        class="text-[13px] font-medium text-[#3A3556] dark:text-[#C9C4DE] first-letter:uppercase truncate">
                                                        {{ t.label }}</p>
                                                    <p v-kira="t.nilai" class="text-[22px] font-semibold leading-none tabular-nums">{{
                                                        nombor(t.nilai) }}</p>
                                                </div>
                                                <div
                                                    class="mt-2 h-1.5 rounded-full bg-[#EEE9FB] dark:bg-white/10 overflow-hidden">
                                                    <div :class="['h-full rounded-full transition-[width] duration-500 bar-tumbuh', t.bar]"
                                                        :style="{ width: `${t.peratus}%` }"></div>
                                                </div>
                                            </div>
                                        </li>
                                    </ul>
                                </section>
                            </template>
                            <template v-else-if="w === 'jadual'">
                                <section
                                    class="h-full bentuk-kad bg-white/80 dark:bg-[#1A1826] ring-1 ring-white/80 dark:ring-white/[.06] shadow-[0_12px_30px_-22px_rgba(60,35,130,.4)] dark:shadow-none p-5 min-w-0">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3">
                                            <IkonHias
                                                :ikon="user.role === 'admin' ? faTriangleExclamation : faListCheck"
                                                :tema="user.role === 'admin' ? 'merah' : 'biru'" :saiz="38" />
                                            <h2 class="text-[16px] font-semibold">{{ sorotan.tajuk }}</h2>
                                        </div>
                                        <Link v-if="sorotan.href" :href="sorotan.href"
                                            class="text-[13px] font-medium text-[#4B2E91] dark:text-[#C4B5FD] hover:underline">
                                            Lihat semua
                                        </Link>
                                    </div>
                                    <div class="mt-3">
                                        <table class="w-full table-fixed text-left text-[13px]">
                                            <thead>
                                                <tr class="text-[12px] text-[#9C97B3] dark:text-[#8F8AA8]">
                                                    <th scope="col" class="py-2 pr-3 font-medium">Nama</th>
                                                    <th v-if="adaTarikh" scope="col"
                                                        class="w-[104px] py-2 px-3 font-medium whitespace-nowrap">Tarikh
                                                    </th>
                                                    <th scope="col" class="w-[140px] py-2 px-3 font-medium">Status</th>
                                                    <th scope="col" class="w-[84px] py-2 pl-3"><span
                                                            class="sr-only">Tindakan</span></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(b, i) in sorotan.senarai" :key="b.id" :style="{ '--k': i }"
                                                    class="baris-masuk baris-geser baris-jadual group [&>td]:py-2.5 [&>td:first-child]:rounded-l-2xl [&>td:last-child]:rounded-r-2xl hover:[&>td]:bg-[#F7F4FE] dark:hover:[&>td]:bg-white/5">
                                                    <td class="pr-3 pl-2">
                                                        <div class="flex items-center gap-3 min-w-0">
                                                            <IkonHias :ikon="b.inisial" :tema="temaAvatar(i)" :saiz="40"
                                                                bulat />
                                                            <div class="min-w-0">
                                                                <p class="text-[14px] font-medium truncate">{{ b.tajuk
                                                                    }}
                                                                </p>
                                                                <p
                                                                    class="text-[12px] text-[#9C97B3] dark:text-[#8F8AA8] truncate">
                                                                    {{ b.sub
                                                                    }}
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td v-if="adaTarikh"
                                                        class="px-3 tabular-nums whitespace-nowrap text-[#3A3556] dark:text-[#C9C4DE]">
                                                        {{
                                                            b.nilai ?? '—' }}</td>
                                                    <td class="px-3">
                                                        <span
                                                            :class="['inline-flex items-center h-7 px-3 rounded-full text-[12px] font-medium whitespace-nowrap', NADA[b.status.nada]]">{{
                                                                b.status.label }}</span>
                                                    </td>
                                                    <td class="pl-3 pr-2 text-right">
                                                        <Link v-if="b.href || sorotan.href"
                                                            :href="b.href ?? sorotan.href"
                                                            class="inline-flex items-center h-8 px-4 rounded-full ring-1 ring-[#E1DBF2] dark:ring-white/[.06] text-[12px] font-medium bg-white dark:bg-[#1A1826] hover:ring-[#4B2E91] hover:text-[#4B2E91]">
                                                            Buka</Link>
                                                    </td>
                                                </tr>
                                                <tr v-if="!sorotan.senarai.length">
                                                    <td colspan="4"
                                                        class="py-10 text-center text-[13px] text-[#B4AFC8] dark:text-[#8F8AA8]">
                                                        Tiada rekod buat masa ini.</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </section>
                            </template>
                            <template v-else-if="w === 'tolok'">
                                <section
                                    class="h-full bentuk-kad bg-white/80 dark:bg-[#1A1826] ring-1 ring-white/80 dark:ring-white/[.06] shadow-[0_12px_30px_-22px_rgba(60,35,130,.4)] dark:shadow-none p-5">
                                    <div class="flex items-center gap-3">
                                        <IkonHias :ikon="faChartPie" tema="jambu" :saiz="38" />
                                        <h2 class="text-[16px] font-semibold">{{ tolok.tajuk }}</h2>
                                    </div>
                                    <div class="mt-6">
                                        <TolokSeparuh :siri="tolok" :label-utama="tolok.utama" />
                                    </div>
                                </section>
                            </template>
                        </div>
                    </div>
                </TransitionGroup>
            </div>

            <!-- =================== PANEL KANAN (boleh diseret) =================== -->
            <aside
                class="bentuk-kad bg-[#EDE7FB]/40 dark:bg-white/[.02] ring-1 ring-white/70 dark:ring-white/[.06] p-5">
                <TransitionGroup tag="div" move-class="transition-transform duration-300" class="flex flex-col gap-5">
                    <div v-for="(w, ki) in papar.sisi" :key="w" data-kad :draggable="modSusun" :style="{ '--k': ki + 4 }"
                        :tabindex="modSusun ? 0 : undefined"
                        :aria-label="modSusun ? `${namaKad(w)}: guna anak panah untuk alih` : undefined" :class="['group/kad relative bentuk-kad transition-[opacity,transform,box-shadow] duration-200', !sudahMasuk && 'kad-masuk',
                            modSusun && 'cursor-grab active:cursor-grabbing outline-dashed outline-2 outline-offset-4 outline-[#7C4DFF]/50 hover:outline-[#7C4DFF] focus-visible:outline-[#4B2E91] focus-visible:outline-[3px]',
                            seret?.kunci === w && 'opacity-40 scale-[.97]']" @dragstart="mulaSeret('sisi', w, $event)"
                        @dragend="tamatSeret" @dragover="atasKad('sisi', w, $event)" @drop.prevent
                        @keydown="modSusun && kekunci('sisi', w, $event)">
                        <span v-if="modSusun"
                            class="absolute left-1/2 -translate-x-1/2 -top-2.5 z-30 flex items-center gap-1 h-5 px-2 rounded-full bg-[#4B2E91] text-white text-[10px] font-semibold shadow"
                            aria-hidden="true">
                            <svg class="w-3 h-2" viewBox="0 0 16 10" fill="currentColor">
                                <circle cx="3" cy="2.5" r="1.4" />
                                <circle cx="8" cy="2.5" r="1.4" />
                                <circle cx="13" cy="2.5" r="1.4" />
                                <circle cx="3" cy="7.5" r="1.4" />
                                <circle cx="8" cy="7.5" r="1.4" />
                                <circle cx="13" cy="7.5" r="1.4" />
                            </svg>
                            Seret
                        </span>
                        <button v-if="!modSusun" type="button" @click="arkibkan(w)"
                            :aria-label="`Arkibkan kad ${namaKad(w)}`"
                            class="absolute bottom-3 right-3 z-20 grid place-items-center w-8 h-8 rounded-full bg-white/90 dark:bg-[#1A1826] text-[#6B6680] dark:text-[#8F8AA8] ring-1 ring-[#E1DBF2] dark:ring-white/[.06] shadow-sm opacity-0 transition-opacity group-hover/kad:opacity-100 focus-visible:opacity-100 hover:text-[#4B2E91]">
                            <FontAwesomeIcon :icon="faBoxArchive" class="text-[13px]" />
                            <span class="tip" role="tooltip">Arkibkan</span>
                        </button>
                        <div :class="['h-full', modSusun && 'pointer-events-none select-none']">
                            <template v-if="w === 'kalender'">
                                <section aria-label="Kalendar tugasan"
                                    class="bentuk-kad bg-white/75 dark:bg-[#1A1826] ring-1 ring-white/80 dark:ring-white/[.06] p-5">
                                    <KalenderMini :acara="papan.kalender" />
                                </section>
                            </template>
                            <template v-else-if="w === 'panel'">
                                <section>
                                    <div class="text-center px-2">
                                        <p
                                            class="text-[12px] font-medium text-[#6E4FC4] dark:text-[#C4B5FD] uppercase tracking-wider">
                                            {{
                                                papan.panel.tajuk }}</p>
                                        <p class="mt-1 text-[18px] font-semibold leading-snug">{{ papan.panel.sub }}</p>
                                    </div>
                                    <ul class="mt-4 space-y-2">
                                        <li v-for="(o, i) in papan.panel.senarai" :key="i" :style="{ '--k': i }"
                                            :class="['baris-masuk flex items-center gap-3 rounded-2xl px-3 py-2.5 ring-1', o.amaran ? 'bg-[#FFF7E6]/90 ring-[#F2D8A7]' : 'bg-white/70 dark:bg-[#1A1826] ring-white/80 dark:ring-white/[.06]']">
                                            <IkonHias :ikon="o.amaran ? faTriangleExclamation : o.inisial"
                                                :tema="o.amaran ? 'kuning' : temaAvatar(i)" :saiz="36" />
                                            <div class="min-w-0">
                                                <p
                                                    :class="['text-[13px] font-semibold truncate', o.amaran && 'text-[#8A5A00]']">
                                                    {{ o.nama }}</p>
                                                <p class="text-[11px] text-[#8E89A6] dark:text-[#8F8AA8] truncate">{{
                                                    o.sub }}</p>
                                            </div>
                                        </li>
                                        <li v-if="!papan.panel.senarai.length"
                                            class="rounded-2xl bg-white/70 dark:bg-[#1A1826] px-4 py-6 text-center text-[13px] text-[#8E89A6] dark:text-[#8F8AA8]">
                                            Tiada rekod.</li>
                                    </ul>
                                </section>
                            </template>
                            <template v-else-if="w === 'peringatan'">
                                <section
                                    class="relative overflow-hidden bentuk-kad bg-[#2B1A5C] dark:bg-[#24203A] dark:ring-1 dark:ring-[#8B5CF6]/20 p-5 text-white">
                                    <svg class="pointer-events-none absolute inset-0 w-full h-full opacity-40"
                                        viewBox="0 0 300 180" preserveAspectRatio="none" aria-hidden="true">
                                        <g fill="none" stroke="#7B5BD6" stroke-width="1">
                                            <path v-for="n in 9" :key="n"
                                                :d="`M-20 ${150 - n * 10} C80 ${100 - n * 14} 180 ${210 - n * 12} 320 ${60 - n * 6}`" />
                                        </g>
                                    </svg>
                                    <div class="relative">
                                        <div class="flex items-center gap-3">
                                            <IkonHias :ikon="faBell" tema="kuning" :saiz="40" />
                                            <p class="text-[13px] text-white/70">Peringatan</p>
                                        </div>
                                        <template v-if="papan.peringatan">
                                            <p class="mt-2 text-[18px] font-semibold leading-snug">{{
                                                papan.peringatan.tajuk
                                                }}</p>
                                            <p class="mt-1 text-[13px] text-white/70">{{ papan.peringatan.teks }}</p>
                                            <Link v-if="papan.peringatan.href" :href="papan.peringatan.href"
                                                class="mt-4 inline-flex items-center gap-2 h-10 px-5 rounded-full bg-white dark:bg-[#1A1826] text-[13px] font-semibold text-[#2B1A5C] hover:bg-[#EDE7FB]">
                                                Pergi sekarang
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                                    stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                                </svg>
                                            </Link>
                                        </template>
                                        <p v-else class="mt-2 text-[16px] font-semibold">Tiada peringatan. Semua
                                            berjalan
                                            lancar.</p>
                                    </div>
                                </section>
                            </template>
                        </div>
                    </div>
                </TransitionGroup>
            </aside>
        </div>
    </div>
</template>

<style scoped>
/* Bentuk segi empat bucu licin ala iOS (squircle). Pelayar yang menyokong corner-shape
   dapat lengkung superelips sebenar; yang lain dapat bucu bulat besar. */
.bentuk-kad {
    border-radius: 30px;
}

.bentuk-bekas {
    border-radius: 40px;
}

@supports (corner-shape: squircle) {
    .bentuk-kad {
        border-radius: 56px;
        corner-shape: squircle;
    }

    .bentuk-bekas {
        border-radius: 72px;
        corner-shape: squircle;
    }
}

/* Nama ditonjolkan dengan sapuan penanda */
.sorot-nama {
    color: #1E1B3A;
    background: linear-gradient(180deg, transparent 58%, rgba(167, 139, 250, .45) 58%);
    padding: 0 .15em;
    border-radius: .2em;
}

/* Butang ikon bulat berkilat + tooltip */
.butang-ikon {
    position: relative;
    display: inline-grid;
    place-items: center;
    width: 46px;
    height: 46px;
    border-radius: 9999px;
    transition: transform .15s ease, box-shadow .2s ease, background .2s ease;
}

.butang-ikon:hover {
    transform: translateY(-1px);
}

.butang-ikon:focus-visible {
    outline: 3px solid #A78BFA;
    outline-offset: 2px;
}

.butang-ungu {
    color: #fff;
    background: linear-gradient(160deg, #8B5CF6 0%, #5B21B6 60%, #3B1A80 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .45), inset 0 -3px 8px rgba(0, 0, 0, .2), 0 12px 22px -12px rgba(75, 46, 145, .95);
}

.butang-kaca {
    color: #3B2275;
    background: linear-gradient(180deg, rgba(255, 255, 255, .95) 0%, rgba(240, 234, 255, .75) 100%);
    box-shadow: inset 0 1px 0 #fff, inset 0 0 0 1px rgba(203, 190, 245, .8), 0 10px 20px -14px rgba(60, 35, 130, .6);
}

.butang-hijau {
    color: #fff;
    background: linear-gradient(160deg, #34D399 0%, #059669 60%, #047857 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .45), inset 0 -3px 8px rgba(0, 0, 0, .2), 0 12px 22px -12px rgba(5, 150, 105, .9);
}

.tip {
    position: absolute;
    bottom: calc(100% + 8px);
    left: 50%;
    transform: translateX(-50%) translateY(4px);
    white-space: nowrap;
    padding: 4px 10px;
    border-radius: 8px;
    background: #1E1B3A;
    color: #fff;
    font-size: 12px;
    font-weight: 500;
    opacity: 0;
    pointer-events: none;
    transition: opacity .15s ease, transform .15s ease;
    z-index: 40;
}

.butang-ikon:hover .tip,
.butang-ikon:focus-visible .tip,
button:hover>.tip,
button:focus-visible>.tip {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
}

/* Kad statistik: hover jadi ungu gelap */
.kad-boleh-gelap {
    transition: background-color .3s ease, color .3s ease, box-shadow .3s ease, transform .2s ease;
}

.kad-boleh-gelap:hover {
    background-color: #4B2E91;
    background-image: linear-gradient(150deg, #6D45D9 0%, #4B2E91 55%, #2B1A5C 100%);
    box-shadow: 0 22px 40px -22px rgba(75, 46, 145, .95);
    --tw-ring-color: transparent;
}

/* Kad tugasan minggu ini: arang gelap dengan cahaya oren dari atas kiri (seperti rujukan) */
.kad-oren {
    position: relative;
    overflow: hidden;
    background:
        radial-gradient(70% 55% at 0% 0%, rgba(255, 106, 0, .55) 0%, rgba(255, 106, 0, .18) 45%, rgba(255, 106, 0, 0) 75%),
        radial-gradient(60% 40% at 100% 110%, rgba(255, 106, 0, .28) 0%, rgba(255, 106, 0, 0) 70%),
        linear-gradient(180deg, #1F1F21 0%, #161617 100%);
    border: 1px solid rgba(255, 255, 255, .08);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .12), 0 24px 48px -26px rgba(0, 0, 0, .8);
}

.kad-oren>* {
    position: relative;
}

/* Mod gelap: permukaan rata, aksen ungu lembut, tiada kontras melampau */
.dark .kad-boleh-gelap:hover {
    background-color: #24212F;
    background-image: none;
    box-shadow: inset 0 0 0 1px rgba(139, 92, 246, .35);
}

.dark .kad-oren {
    background:
        radial-gradient(70% 55% at 0% 0%, rgba(255, 106, 0, .22) 0%, rgba(255, 106, 0, .06) 50%, rgba(255, 106, 0, 0) 75%),
        #1A1826;
    border-color: rgba(255, 255, 255, .06);
    box-shadow: none;
}

.dark .butang-ungu {
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .2), 0 8px 18px -12px rgba(0, 0, 0, .8);
}

.dark .sorot-nama {
    color: #EEEBFA;
}

.dark .butang-kaca {
    color: #DDD6FE;
    background: linear-gradient(180deg, rgba(48, 42, 76, .95) 0%, rgba(34, 30, 56, .85) 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .08), inset 0 0 0 1px rgba(139, 92, 246, .3), 0 10px 20px -14px rgba(0, 0, 0, .8);
}

.dark .tip {
    background: #EEEBFA;
    color: #1E1B3A;
}
</style>


<style scoped>
/* ---------- Interaksi papan pemuka (gaya kad asal tidak diubah) ---------- */

/* Kad masuk berperingkat: naik + pudar */
.kad-masuk {
    animation: kadMasuk 520ms cubic-bezier(.2, 0, 0, 1) backwards;
    animation-delay: calc(var(--k, 0) * 60ms);
}

@keyframes kadMasuk {
    from {
        opacity: 0;
        transform: translateY(12px);
        filter: blur(4px);
    }

    to {
        opacity: 1;
        transform: none;
        filter: none;
    }
}

/* Baris senarai & jadual masuk berperingkat */
.baris-masuk {
    animation: barisMasuk 400ms cubic-bezier(.2, 0, 0, 1) backwards;
    animation-delay: calc(300ms + var(--k, 0) * 50ms);
}

@keyframes barisMasuk {
    from {
        opacity: 0;
        transform: translateY(6px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

/* Bar kemajuan tumbuh dari kiri */
.bar-tumbuh {
    transform-origin: left;
    animation: barTumbuh 900ms cubic-bezier(.2, 0, 0, 1) 350ms both;
}

@keyframes barTumbuh {
    from {
        transform: scaleX(0);
    }

    to {
        transform: scaleX(1);
    }
}

/* Maklum balas tekan (serta-merta semasa ditekan) */
[data-kad] :deep(a.bentuk-kad:active) {
    transform: scale(.985);
    transition-duration: 80ms;
}

.butang-ikon:active {
    transform: scale(.94);
    transition-duration: 80ms;
}

/* Baris jadual: sorotan bila ditekan */
.baris-jadual:active > td {
    background: #EFE9FD;
}

:global(.dark) .baris-jadual:active > td {
    background: rgba(255, 255, 255, .08);
}

@media (prefers-reduced-motion: reduce) {
    .kad-masuk,
    .baris-masuk,
    .bar-tumbuh {
        animation: none;
    }

    [data-kad] :deep(a.bentuk-kad:active),
    .butang-ikon:active {
        transform: none;
    }
}
</style>


<style scoped>
/* ---------- Animasi gaya kad Pilihan Jadual (gaya asas kad tidak diubah) ---------- */
/* Bayang lebih dalam bila ditunjuk, mengecil sedikit bila ditekan */
[data-kad] {
    transition: transform 180ms cubic-bezier(.2, 0, 0, 1), box-shadow 260ms ease, opacity 200ms ease;
}

[data-kad]:hover {
    box-shadow: 0 24px 44px -26px rgba(60, 35, 130, .5);
}

[data-kad]:active {
    transform: scale(.985);
    transition-duration: 90ms;
}

/* Ikon berkilat: naik & condong seperti helaian depan kad pilihan */
[data-kad] :deep(.ikon-hias) {
    transition: transform 380ms cubic-bezier(.2, 0, 0, 1);
}

[data-kad]:hover :deep(.ikon-hias) {
    transform: translateY(-3px) rotate(-6deg);
}

[data-kad]:hover :deep(.baris-geser .ikon-hias) {
    transform: translateY(-1px) rotate(-4deg);
}

/* Baris dalam kad beralih satu demi satu */
.baris-geser {
    transition: transform 300ms cubic-bezier(.2, 0, 0, 1);
    transition-delay: calc(var(--k, 0) * 35ms);
}

[data-kad]:hover .baris-geser {
    transform: translateX(3px);
}

/* Anak panah kad statistik menolak ke arah destinasi */
.panah-kad svg {
    transition: transform 220ms cubic-bezier(.2, 0, 0, 1);
}

[data-kad]:hover .panah-kad svg {
    transform: translate(2px, -2px);
}

@media (prefers-reduced-motion: reduce) {
    [data-kad],
    [data-kad] :deep(.ikon-hias),
    .baris-geser,
    .panah-kad svg {
        transition: none;
    }

    [data-kad]:active,
    [data-kad]:hover :deep(.ikon-hias),
    [data-kad]:hover .baris-geser,
    [data-kad]:hover .panah-kad svg {
        transform: none;
    }
}
</style>


<style scoped>
/* Ayat perbandingan: penuh dalam satu baris; saiz tulisan mengecil sendiri ikut lebar kad */
.nota-baris {
    container-type: inline-size;
    font-size: 12px;
}

.nota-teks {
    font-size: clamp(9.5px, calc((100cqi - 60px) / 12), 12px);
    letter-spacing: -0.005em;
}

/* Lencana perbandingan di bawah kad statistik: satu baris, warna ikut arah */
.nota-naik {
    background: #E3F5EC;
    color: #1F7A4D;
}

.nota-turun {
    background: #FDE8E8;
    color: #B42318;
}

.nota-sama {
    background: #F1EFF6;
    color: #6B6680;
}

/* Kad ungu penuh / kad dihover (latar gelap): lencana lut sinar */
.nota-atas-ungu,
.group:hover .nota-naik,
.group:hover .nota-turun,
.group:hover .nota-sama {
    background: rgba(255, 255, 255, .16);
    color: #fff;
}

:global(.dark) .nota-naik {
    background: rgba(16, 185, 129, .15);
    color: #6EE7B7;
}

:global(.dark) .nota-turun {
    background: rgba(244, 63, 94, .15);
    color: #FDA4AF;
}
</style>
