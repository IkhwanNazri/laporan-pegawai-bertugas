// Pemalar & fungsi bantu papan pemuka.
import {
    faCalendarCheck, faCalendarDays, faChartColumn, faChartPie, faCircleCheck, faEnvelopeOpenText, faFileLines,
    faHourglassHalf, faLayerGroup, faUserShield, faUserTie, faUsers,
} from '@fortawesome/free-solid-svg-icons'

export const nombor = (n) => new Intl.NumberFormat('ms-MY').format(n ?? 0)

const ymd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

// Isnin & Ahad bagi minggu semasa
const mingguIni = () => {
    const kini = new Date()
    const isnin = new Date(kini.getFullYear(), kini.getMonth(), kini.getDate() - ((kini.getDay() + 6) % 7))
    const ahad = new Date(isnin.getFullYear(), isnin.getMonth(), isnin.getDate() + 6)
    return { isnin, ahad }
}

// "08/12 – 14/12/2026"
export const labelJulatMinggu = () => {
    const { isnin, ahad } = mingguIni()
    const f = (d, tahun) => d.toLocaleDateString('ms-MY', { day: '2-digit', month: '2-digit', ...(tahun && { year: 'numeric' }) })
    return `${f(isnin)} – ${f(ahad, true)}`
}

// Bilangan acara kalendar dalam minggu semasa (Isnin - Ahad)
export const kiraAcaraMingguIni = (kalender) => {
    const { isnin, ahad } = mingguIni()
    return kalender.filter(a => a.tarikh >= ymd(isnin) && a.tarikh <= ymd(ahad)).length
}

const TEMA_AVATAR = ['ungu', 'jambu', 'kuning', 'biru']
export const temaAvatar = (i) => TEMA_AVATAR[i % TEMA_AVATAR.length]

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
export const ikonKad = (tajuk, i) => {
    const [, ikon, tema] = IKON_KAD.find(([re]) => re.test(tajuk)) ?? [null, faChartColumn, 'ungu']
    return { ikon, tema: i === 0 ? 'kuning' : tema } // kad pertama (ungu penuh) guna ikon kuning
}

// Warna lencana status
export const NADA = {
    jaya: 'bg-[#E3F5EC] text-[#1F7A4D] dark:bg-emerald-500/15 dark:text-emerald-300',
    amaran: 'bg-[#FEF3C7] text-[#8A5A00] dark:bg-amber-500/15 dark:text-amber-300',
    bahaya: 'bg-[#FDE8E8] text-[#B42318] dark:bg-rose-500/15 dark:text-rose-300',
    info: 'bg-[#E4F0FB] text-[#1D5FA8] dark:bg-sky-500/15 dark:text-sky-300',
    neutral: 'bg-[#F1EFF6] text-[#6B6680] dark:text-[#8F8AA8]',
}

// Tolok: kad donut terakhir; segmen "baik" didahulukan, "belum / menunggu" diakhirkan
export const kiraTolok = (statistik) => {
    const kad = [...statistik].reverse().find(k => k.carta === 'donut')
    if (!kad) return null
    const pasangan = kad.siri.label.map((l, i) => ({ l, n: kad.siri.nilai[i] }))
    const pangkat = (l) => (/selesai|disahkan|ada aras/i.test(l) ? 0 : /belum|menunggu/i.test(l) ? 2 : 1)
    pasangan.sort((a, b) => pangkat(a.l) - pangkat(b.l))
    return { tajuk: kad.tajuk, label: pasangan.map(p => p.l), nilai: pasangan.map(p => p.n), utama: (pasangan[0]?.l ?? 'selesai').toLowerCase() }
}

// Kelas Tailwind dikongsi kad putih standard
export const KAD_PUTIH = 'h-full bentuk-kad bg-white/80 dark:bg-[#1A1826] ring-1 ring-white/80 dark:ring-white/[.06] shadow-[0_12px_30px_-22px_rgba(60,35,130,.4)] dark:shadow-none p-5'
