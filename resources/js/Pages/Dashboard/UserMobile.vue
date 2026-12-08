<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import MobileBottomNav from '../Components/MobileBottomNav.vue'
import HiasanBawah from '../Components/HiasanBawah.vue'
import BottomSheet from '../Components/BottomSheet.vue'
import { usePage } from '@inertiajs/vue3'
import { notifikasiLangsung } from '../../composables/notifikasiLangsung.js'

const props = defineProps({
    user: { type: Object, default: null },
    jaduals: { type: Array, default: () => [] }, // jadual user ini (atau sebagai pengganti), berserta laporan
})

// Status laporan: langkah ke berapa daripada 3, semakan yang masih tinggal, dan warnanya
const STATUS_LAPORAN = {
    dalam_proses: { langkah: 1, baki: 'Tinggal semakan PKA & PPKJ', jalur: 'bg-amber-400' },
    dihantar_ppkj: { langkah: 2, baki: 'Tinggal semakan PPKJ', jalur: 'bg-[#1a6bf0]' },
    disahkan: { langkah: 3, baki: 'Disahkan', jalur: 'bg-emerald-500' },
    selesai: { langkah: 3, baki: 'Selesai', jalur: 'bg-emerald-500' },
}
const statusLaporan = (j) => STATUS_LAPORAN[j.laporan?.status_pengesahan] ?? STATUS_LAPORAN.dalam_proses
const peratus = (j) => Math.round((statusLaporan(j).langkah / 3) * 100)

// ikon: gambar dalam public/asset
const MENU_PINTAS = [
    { label: 'Jadual', href: '/user/jadual', ikon: '/asset/icon-calendar.png' },
    { label: 'Laporan', href: '/user/laporan', ikon: '/asset/icon-laporan.png' },
]

// Fail dalam public/ (bukan dibundle oleh Vite, jadi guna :src)
const LATAR_KPN = '/asset/kpn.png'
const LOGO_KPN = '/asset/logo.PNG'
const KALENDAR_3D = '/asset/biru%203d.png'
const KALENDAR_LATAR = '/asset/calendar.png' // corak pudar di belakang kad Tugas Hari Ini
// Ikon pudar di belakang kad bento
const LATAR_JAM = '/asset/clock.png'
const LATAR_KALENDAR = '/asset/calendar.png'
const LATAR_DOKUMEN = '/asset/document.png'
const IKON_TERTUNGGAK = '/asset/3d%20icon.png' // kalendar merah 3D

// Jam masa nyata di sebelah tajuk
const sekarang = ref(new Date())
let pemasaJam
onMounted(() => { pemasaJam = setInterval(() => { sekarang.value = new Date() }, 1000) })
onUnmounted(() => clearInterval(pemasaJam))
// Format 12 jam: 0 jadi 12, 13 jadi 01
const jamJam = computed(() => String(sekarang.value.getHours() % 12 || 12).padStart(2, '0'))
const pagiPetang = computed(() => (sekarang.value.getHours() < 12 ? 'AM' : 'PM'))
const jamMinit = computed(() => String(sekarang.value.getMinutes()).padStart(2, '0'))
const hariJam = computed(() => sekarang.value.toLocaleDateString('ms-MY', { weekday: 'long' }))
const tarikhJam = computed(() => sekarang.value.toLocaleDateString('ms-MY', { day: 'numeric', month: 'short', year: 'numeric' }))

const namaPendek = computed(() => props.user?.name?.split(' ').slice(0, 2).join(' ') ?? 'Pengguna')
const inisial = computed(() => props.user?.name?.charAt(0)?.toUpperCase() ?? 'U')

const hariIni = new Date()
hariIni.setHours(0, 0, 0, 0)
const tarikh = (j) => {
    const d = new Date(j.tarikh)
    d.setHours(0, 0, 0, 0)
    return d
}

const tugasHariIni = computed(() => props.jaduals.find(j => tarikh(j).getTime() === hariIni.getTime()))
// Jadual lepas yang belum dilaporkan (tugas hari ini sudah ada butang sendiri)

// Kad status (bento kiri):
// - merah  : ada tugasan perlu tindakan (jadual hari ini / lepas tanpa laporan, atau laporan dipulangkan PKA)
// - kuning : tiada tindakan sekarang, tetapi ada jadual baharu daripada PKA yang akan datang
// - hijau  : semua beres
const STATUS_PERLU_TINDAKAN = ['menunggu_tindakan_user', 'ditolak']
const perluTindakan = computed(() => props.jaduals.filter(j =>
    (!j.laporan && tarikh(j) <= hariIni) || STATUS_PERLU_TINDAKAN.includes(j.laporan?.status_pengesahan)))
const tugasanBaharu = computed(() => props.jaduals.filter(j => !j.laporan && tarikh(j) > hariIni))
const kadStatus = computed(() => {
    if (perluTindakan.value.length) {
        const dipulangkan = perluTindakan.value.some(j => STATUS_PERLU_TINDAKAN.includes(j.laporan?.status_pengesahan))
        return {
            bil: perluTindakan.value.length, lencana: 'Perlu tindakan', ikon: 'triangle-exclamation',
            teks: dipulangkan ? 'laporan perlu tindakan anda' : 'laporan belum dihantar',
            pautan: '/user/laporan/mobile', cta: 'Hantar', amaran: true,
            latar: 'bg-gradient-to-br from-[#f43f5e] via-[#fb6f7f] to-[#ffb3ae] shadow-lg shadow-rose-300',
        }
    }
    if (tugasanBaharu.value.length) {
        return {
            bil: tugasanBaharu.value.length, lencana: 'Tugasan baharu', ikon: 'calendar-days',
            teks: 'jadual bertugas akan datang', pautan: '/user/jadual', cta: 'Lihat', amaran: false,
            latar: 'bg-gradient-to-br from-[#f59e0b] via-[#fbbf24] to-[#fde68a] shadow-lg shadow-amber-200',
        }
    }
    return {
        bil: 0, lencana: 'Selesai', ikon: 'circle-check', teks: 'Semua laporan telah dihantar',
        pautan: '/user/laporan', cta: null, amaran: false,
        latar: 'bg-gradient-to-br from-[#10b981] via-[#34c995] to-[#a7ecd0] shadow-lg shadow-emerald-200',
    }
})
const akanDatang = computed(() => props.jaduals.filter(j => tarikh(j) > hariIni).slice(0, 5))
const jumlahLaporan = computed(() => props.jaduals.filter(j => j.laporan).length)
const laporanTerkini = computed(() =>
    props.jaduals.filter(j => j.laporan).sort((a, b) => tarikh(b) - tarikh(a)).slice(0, 3),
)

const formatTarikh = (j, opsyen = { weekday: 'long', day: 'numeric', month: 'long' }) =>
    tarikh(j).toLocaleDateString('ms-MY', opsyen)

// Berapa hari lagi sebelum tugas: "Esok", "3 hari lagi"
const bakiHari = (j) => {
    const hari = Math.round((tarikh(j) - hariIni) / 86400000)
    return hari === 1 ? 'Esok' : `${hari} hari lagi`
}

// Jalur tarikh: 30 hari bermula hari ini, boleh scroll ke kanan dan ketik untuk lihat butiran
const BIL_HARI_JALUR = 30
const kunciTarikh = (d) => `${d.getFullYear()}-${d.getMonth()}-${d.getDate()}`
const senaraiHari = computed(() => {
    const jadualIkutTarikh = new Map(props.jaduals.map(j => [kunciTarikh(tarikh(j)), j]))
    return Array.from({ length: BIL_HARI_JALUR }, (_, i) => {
        const d = new Date(hariIni)
        d.setDate(d.getDate() + i)
        const kunci = kunciTarikh(d)
        return {
            kunci,
            tarikh: d,
            huruf: d.toLocaleDateString('ms-MY', { weekday: 'short' }).slice(0, 3),
            nombor: String(d.getDate()).padStart(2, '0'),
            hariIni: i === 0,
            jadual: jadualIkutTarikh.get(kunci) ?? null,
        }
    })
})

// Modal butiran tarikh
const hariDipilih = ref(null)
const pilihHari = (h) => { hariDipilih.value = h }
const tutupHari = () => { hariDipilih.value = null }
const tajukHariDipilih = computed(() => hariDipilih.value?.tarikh
    .toLocaleDateString('ms-MY', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) ?? '')

// Bell: bilangan e-mel/notifikasi belum dibaca (dikongsi oleh HandleInertiaRequests)
// Dikemas kini terus oleh IslandNotifikasi bila notifikasi baharu masuk
const belumDibaca = computed(() => notifikasiLangsung.belumDibaca ?? usePage().props.unreadCount ?? 0)

const tarikhHariIni = hariIni.toLocaleDateString('ms-MY', { weekday: 'long', day: 'numeric', month: 'short' })

// Amaran kata laluan (dikongsi oleh HandleInertiaRequests): dijana sistem / hampir tamat
const kataLaluan = computed(() => usePage().props.kataLaluan)
// Butang X: sembunyikan kad untuk sesi browser ini (muncul semula bila log masuk / buka browser baharu)
const kunciTutupAmaran = () => `amaran-kata-laluan-kad:${kataLaluan.value?.tamat ?? ''}`
const amaranDitutup = ref((() => {
    try { return sessionStorage.getItem(kunciTutupAmaran()) === '1' } catch { return false }
})())
const tutupAmaran = () => {
    amaranDitutup.value = true
    try { sessionStorage.setItem(kunciTutupAmaran(), '1') } catch { /* storan disekat: tutup untuk paparan ini sahaja */ }
}

// Modal amaran: dibuka selepas SETIAP log masuk selagi kata laluan belum ditukar
const modalAmaran = ref(false)
onMounted(() => {
    if (!kataLaluan.value?.popup) return
    amaranDitutup.value = false // log masuk baharu: kad dipapar semula
    try { sessionStorage.removeItem(kunciTutupAmaran()) } catch { /* abaikan */ }
    modalAmaran.value = true
})
const amaranKataLaluan = computed(() => {
    const k = kataLaluan.value
    if (!k || amaranDitutup.value) return null
    return {
        tajuk: k.dijana ? 'Tukar kata laluan anda' : 'Kata laluan hampir tamat',
        sub: k.dijana
            ? `Kata laluan dari e-mel sah hingga ${k.tamat}`
            : `Tamat pada ${k.tamat}`,
        baki: Math.max(k.baki, 0),
    }
})

const lokasi = (j) => [j.bahagian?.kod_bahagian, j.aras ? `Aras ${j.aras}` : null].filter(Boolean).join(' · ') || '-'

// Kandungan kad Tugas Hari Ini ikut keadaan
const kadTugas = computed(() => {
    const t = tugasHariIni.value
    if (!t) return { tajuk: 'Tiada Tugas', sub: 'Anda tidak bertugas hari ini', butang: { label: 'Lihat Jadual', href: '/user/jadual' } }
    if (t.laporan) return { tajuk: lokasi(t), sub: 'Laporan hari ini telah dihantar', butang: null }
    return { tajuk: lokasi(t), sub: 'Sila Lengkapkan Tugasan', butang: { label: 'Isi Laporan Bertugas', href: `/user/laporan/mobile?jadual_id=${t.id}` } }
})
</script>

<template>
    <div
        class="relative isolate mx-auto min-h-[100dvh] w-full max-w-md overflow-x-hidden bg-[#f4f8fe] font-jakarta text-[#0e1e3b] antialiased pb-32">

        <!-- Latar bangunan KPN (pudar ke bawah) + cahaya lembut -->
        <!-- Gambar penuh hingga kad Tugas Hari Ini (~250px), kemudian pudar perlahan hingga 520px -->
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-[520px] overflow-hidden
                [mask-image:linear-gradient(to_bottom,black_250px,transparent)]">
            <img :src="LATAR_KPN" alt="" class="absolute inset-0 size-full object-cover object-[72%_bottom]">
            <!-- Lapisan biru gelap supaya teks putih di atas gambar jelas -->
            <div class="absolute inset-0 bg-gradient-to-b from-[#0b2a6b]/75 via-[#0f3a8a]/45 via-60% to-[#0f3a8a]/10">
            </div>
        </div>

        <!-- HEADER -->
        <header class="relative flex items-center justify-between px-5 pt-[max(env(safe-area-inset-top),20px)]">
            <a href="/profile" class="flex min-w-0 items-center gap-3">
                <span
                    class="grid size-11 shrink-0 place-items-center rounded-full bg-gradient-to-br from-blue-600 to-violet-800 text-[16px] font-bold text-white ring-2 ring-white shadow-md">
                    {{ inisial }}
                </span>
                <span class="min-w-0">
                    <span class="block text-[12px] text-white">Selamat bertugas,</span>
                    <span class="block truncate text-[15px] font-semibold text-white">{{ namaPendek }}</span>
                </span>
            </a>
            <a href="/user/email" aria-label="Peti masuk e-mel"
                class="relative grid size-11 shrink-0 place-items-center rounded-full  text-[22px] text-white">
                <font-awesome-icon icon="bell" />
                <span v-if="belumDibaca"
                    class="absolute right-1 top-1 grid min-w-[18px] place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-[18px] text-white ring-2 ring-white">
                    {{ belumDibaca > 9 ? '9+' : belumDibaca }}</span>
            </a>
        </header>

        <main class="relative mt-5 space-y-6 px-5">

            <!-- Jata + nama kementerian -->
            <div class="flex items-center gap-2.5 px-1 drop-shadow-[0_2px_8px_rgba(11,42,107,0.35)]">
                <img :src="LOGO_KPN" alt="Jata Kementerian Perpaduan Negara" class="h-10 w-auto shrink-0">
                <p class="text-[11px] font-bold uppercase leading-tight tracking-[0.08em] text-white">
                    Kementerian<br>Perpaduan Negara
                </p>
            </div>

            <div class="!mt-3 flex items-end justify-between gap-3 px-1">
                <h3
                    class="text-[34px] font-extrabold leading-[1.05] tracking-[-0.03em] text-white drop-shadow-[0_2px_8px_rgba(11,42,107,0.35)]">
                    Sistem<br>Pegawai<br><span class="text-white ">Bertugas</span>
                </h3>

                <!-- Jam: jam bergaris luar, minit penuh; tarikh & hari di bawah -->
                <div class="shrink-0 text-right text-white drop-shadow-[0_2px_8px_rgba(11,42,107,0.35)]">
                    <p class="font-jam text-[60px] leading-[0.9] tracking-[-0.01em] tabular-nums"
                        aria-label="Masa sekarang">
                        <span class="text-transparent [-webkit-text-stroke:1.5px_white]">{{ jamJam }}</span><span>{{
                            jamMinit }}</span><span
                            class="ml-1 align-top font-jakarta text-[13px] font-bold tracking-normal">{{ pagiPetang
                            }}</span>
                    </p>
                    <p class="mt-1.5 text-[13px] font-semibold capitalize">{{ hariJam }}</p>
                    <p class="text-[12px] text-white/80">{{ tarikhJam }}</p>
                </div>
            </div>

            <!-- TUGAS HARI INI (kad utama) -->
            <!-- Tajuk diletak DALAM kad supaya tidak bertindih dengan gambar latar -->
            <section>
                <!-- Satu kad untuk semua keadaan: bertugas / sudah lapor / tidak bertugas -->
                <article
                    class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-[#3a86ff] via-[#5b9bff] to-[#a9c9ff] p-5 text-white shadow-lg shadow-blue-300">
                    <!-- Ikon kalendar besar pudar sebagai corak latar -->
                    <img :src="KALENDAR_LATAR" alt="" aria-hidden="true"
                        class="pointer-events-none absolute right-5 top-1/2 w-[180px] -translate-y-1/2 opacity-25">

                    <!-- Kalendar 3D (public/asset/biru 3d.png) -->
                    <img :src="KALENDAR_3D" alt="" aria-hidden="true"
                        class="pointer-events-none absolute -right-8 top-3 w-[200px] drop-shadow-[0_10px_16px_rgba(30,58,138,0.35)]">

                    <div class="relative pr-24">
                        <p class="flex items-center gap-2 text-[15px] font-medium">
                            <font-awesome-icon icon="bullseye" class="text-[18px]" /> Tugas Hari Ini
                        </p>
                        <p class="mt-2 truncate text-[28px] font-semibold leading-tight tracking-[-0.01em]">{{
                            kadTugas.tajuk }}</p>
                        <p class="mt-1 text-[13px] text-white/90">{{ kadTugas.sub }}</p>
                    </div>

                    <a v-if="kadTugas.butang" :href="kadTugas.butang.href"
                        class="relative mt-5 flex h-12 items-center justify-center rounded-2xl bg-white text-[15px] font-semibold text-blue-600 shadow-[0_8px_16px_rgba(30,58,138,0.18)] active:scale-[0.98] transition">
                        {{ kadTugas.butang.label }}
                    </a>
                    <p v-else
                        class="relative mt-5 flex h-12 items-center justify-center gap-2 rounded-2xl bg-white/25 text-[15px] font-semibold ring-1 ring-white/50 backdrop-blur-md">
                        <font-awesome-icon icon="circle-check" /> Laporan Dihantar
                    </p>
                </article>
            </section>

            <!-- AMARAN KATA LALUAN: gaya sama dengan kad lain (pil kaca, nombor besar, ikon pudar) -->
            <a v-if="amaranKataLaluan" href="/profile" role="alert"
                class="relative flex items-center gap-4 overflow-hidden rounded-3xl bg-gradient-to-br from-[#be123c] via-[#e11d48] to-[#fb7185] p-4 text-white shadow-lg shadow-rose-300 active:scale-[0.98] transition">
                <!-- Mangga pudar sebagai corak latar -->
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                    class="pointer-events-none absolute -right-4 -bottom-6 w-[120px] text-white/15">
                    <rect x="4" y="11" width="16" height="10" rx="2" />
                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                </svg>

                <!-- Tutup kad (tidak membuka pautan) -->
                <button type="button" @click.prevent.stop="tutupAmaran" aria-label="Tutup amaran"
                    class="absolute right-2.5 top-2.5 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-white/20 ring-1 ring-white/40 backdrop-blur-md active:scale-90 transition">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>

                <div class="relative min-w-0 flex-1">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-white/25 px-2.5 py-1 text-[11px] font-semibold ring-1 ring-white/40 backdrop-blur-md">
                        <font-awesome-icon icon="triangle-exclamation" class="text-[12px]" /> Keselamatan akaun
                    </span>
                    <p class="mt-2 text-[17px] font-semibold leading-tight">{{ amaranKataLaluan.tajuk }}</p>
                    <p class="mt-0.5 text-[12px] text-white/85">{{ amaranKataLaluan.sub }}</p>
                    <span class="mt-2 flex items-center gap-1 text-[13px] font-semibold">
                        Tukar sekarang <font-awesome-icon icon="arrow-right" class="text-[11px]" />
                    </span>
                </div>

                <div class="relative shrink-0 pt-6 text-right">
                    <span class="block text-[40px] font-bold leading-none tracking-[-0.04em] tabular-nums">{{
                        amaranKataLaluan.baki }}</span>
                    <span class="text-[12px] text-white/85">hari lagi</span>
                </div>
            </a>

            <!-- BENTO: kiri = status laporan tertunggak, kanan = Jadual & Laporan -->
            <div class="grid grid-cols-2 gap-3">
                <!-- Tertunggak (merah) atau semua beres (hijau); gaya sama dengan kad Tugas Hari Ini -->
                <a :href="kadStatus.pautan" :role="kadStatus.amaran ? 'alert' : undefined"
                    class="relative row-span-2 flex min-h-[204px] flex-col overflow-hidden rounded-3xl p-4 text-white active:scale-[0.98] transition"
                    :class="kadStatus.latar">
                    <!-- Jam pudar sebagai latar -->
                    <img :src="LATAR_JAM" alt="" aria-hidden="true"
                        class="pointer-events-none absolute -left-8 -top-6 w-[140px] object-contain opacity-25">
                    <!-- Ikon 3D di depan, terpotong di sudut bawah -->
                    <img :src="IKON_TERTUNGGAK" alt="" aria-hidden="true"
                        class="pointer-events-none absolute -bottom-5 -right-7 w-[124px] object-contain drop-shadow-[0_10px_14px_rgba(0,0,0,0.18)]">

                    <span
                        class="relative inline-flex w-fit items-center gap-1.5 rounded-full bg-white/25 px-2.5 py-1 text-[11px] font-semibold ring-1 ring-white/40 backdrop-blur-md">
                        <font-awesome-icon :icon="kadStatus.ikon" class="text-[15px]" />
                        {{ kadStatus.lencana }}
                    </span>

                    <span
                        class="relative mt-3 block text-[44px] font-bold leading-none tracking-[-0.04em] tabular-nums">{{
                            kadStatus.bil }}</span>
                    <span class="relative mt-1 block max-w-[110px] text-[13px] leading-snug text-white">
                        {{ kadStatus.teks }}
                    </span>

                    <span v-if="kadStatus.cta"
                        class="relative mt-auto flex items-center gap-1 text-[13px] font-semibold">
                        {{ kadStatus.cta }} <font-awesome-icon icon="arrow-right" class="text-[11px]" />
                    </span>
                </a>

                <!-- Jadual -->
                <a href="/user/jadual"
                    class="relative flex h-[96px] flex-col justify-between overflow-hidden rounded-3xl bg-gradient-to-br from-white to-[#e4eeff] p-3.5 ring-1 ring-[#d6e4ff] shadow-[0_6px_16px_rgba(27,58,107,0.10)] active:scale-[0.98] transition">
                    <img :src="LATAR_KALENDAR" alt="" aria-hidden="true"
                        class="pointer-events-none absolute -left-4 -top-4 w-[84px] object-contain opacity-20">
                    <img :src="MENU_PINTAS[0].ikon" alt="" aria-hidden="true"
                        class="pointer-events-none absolute -bottom-3 -right-3 w-[72px] object-contain drop-shadow-[0_6px_10px_rgba(27,58,107,0.15)]">
                    <span class="relative text-[14px] font-bold text-[#0e1e3b]">Jadual</span>
                    <span class="relative flex items-baseline gap-1.5">
                        <span
                            class="text-[26px] font-bold leading-none tracking-[-0.03em] tabular-nums text-[#1a6bf0]">{{
                                akanDatang.length }}</span>
                        <span class="text-[12px] text-[#5a6a85]">akan datang</span>
                    </span>
                </a>

                <!-- Laporan -->
                <a href="/user/laporan"
                    class="relative flex h-[96px] flex-col justify-between overflow-hidden rounded-3xl bg-gradient-to-br from-white to-[#fff3d6] p-3.5 ring-1 ring-[#ffe7a8] shadow-[0_6px_16px_rgba(27,58,107,0.10)] active:scale-[0.98] transition">
                    <img :src="LATAR_DOKUMEN" alt="" aria-hidden="true"
                        class="pointer-events-none absolute -left-4 -top-4 w-[84px] object-contain opacity-20">
                    <img :src="MENU_PINTAS[1].ikon" alt="" aria-hidden="true"
                        class="pointer-events-none absolute -bottom-3 -right-3 w-[72px] object-contain drop-shadow-[0_6px_10px_rgba(27,58,107,0.15)]">
                    <span class="relative text-[14px] font-bold text-[#0e1e3b]">Laporan</span>
                    <span class="relative flex items-baseline gap-1.5">
                        <span
                            class="text-[26px] font-bold leading-none tracking-[-0.03em] tabular-nums text-[#b7791f]">{{
                                jumlahLaporan }}</span>
                        <span class="text-[12px] text-[#5a6a85]">dihantar</span>
                    </span>
                </a>
            </div>

            <!-- JADUAL: jalur 7 hari bermula hari ini, hari bertugas ditanda -->
            <section>
                <div class="mb-3 flex items-baseline justify-between px-1">
                    <h2 class="text-[15px] font-bold">Jadual akan datang</h2>
                    <a href="/user/jadual" class="text-[13px] font-medium text-[#1a6bf0]">Lihat semua</a>
                </div>

                <!-- Jalur tarikh: scroll melintang, ketik untuk butiran. Hari ini biru, hari lain putih, titik = ada tugas -->
                <div
                    class="-mx-5 snap-x snap-mandatory overflow-x-auto overscroll-x-contain px-5 pb-3 pt-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    <ol class="flex w-max gap-2">
                        <li v-for="h in senaraiHari" :key="h.kunci" class="snap-start">
                            <button type="button" @click="pilihHari(h)"
                                :aria-label="h.tarikh.toLocaleDateString('ms-MY', { weekday: 'long', day: 'numeric', month: 'long' }) + (h.jadual ? ', ada tugas' : '')"
                                class="flex w-[52px] flex-col items-center rounded-2xl pb-2 pt-2.5 transition active:scale-95"
                                :class="h.hariIni
                                    ? 'bg-gradient-to-b from-[#3a86ff] to-[#1a5fd6] text-white shadow-[0_8px_18px_rgba(26,95,214,0.35)]'
                                    : 'bg-white text-[#8a97ad] shadow-[0_4px_12px_rgba(27,58,107,0.06)]'">
                                <span class="text-[10px] font-semibold uppercase tracking-[0.04em]">{{ h.huruf }}</span>
                                <span class="my-1.5 h-px w-5"
                                    :class="h.hariIni ? 'bg-white/50' : 'bg-[#e3ebf7]'"></span>
                                <span class="text-[16px] font-semibold tabular-nums"
                                    :class="h.hariIni ? '' : 'text-[#5a6a85]'">{{ h.nombor }}</span>
                                <span class="mt-1 size-1.5 rounded-full"
                                    :class="h.jadual ? (h.hariIni ? 'bg-white' : 'bg-[#1a6bf0]') : 'bg-transparent'"></span>
                            </button>
                        </li>
                    </ol>
                </div>

                <ul v-if="akanDatang.length" class="mt-4 border-t border-[#dfe7f3]">
                    <li v-for="j in akanDatang.slice(0, 3)" :key="j.id"
                        class="flex items-baseline gap-3 border-b border-[#dfe7f3] px-1 py-3">
                        <span class="w-[84px] shrink-0 text-[14px] font-semibold">{{ formatTarikh(j, {
                            weekday: 'short',
                            day: 'numeric'
                        }) }} {{ formatTarikh(j, { month: 'short' }) }}</span>
                        <span class="min-w-0 flex-1 truncate text-[13px] text-[#5a6a85]">{{ lokasi(j) }}</span>
                        <span class="shrink-0 text-[12px] text-[#8a97ad]">{{ bakiHari(j) }}</span>
                    </li>
                </ul>
                <p v-else class="mt-4 border-t border-[#dfe7f3] px-1 pt-3 text-[13px] text-[#5a6a85]">Tiada jadual akan
                    datang.</p>
            </section>

            <!-- LAPORAN TERKINI: setiap laporan tunjuk di mana ia dalam aliran pengesahan PKA → PPKJ → Disahkan -->
            <section>
                <div class="mb-3 flex items-baseline justify-between px-1">
                    <h2 class="text-[15px] font-bold">Laporan terkini</h2>
                    <a href="/user/laporan" class="text-[13px] font-medium text-[#1a6bf0]">Lihat semua</a>
                </div>
                <ul v-if="laporanTerkini.length" class="space-y-2">
                    <li v-for="j in laporanTerkini" :key="j.id"
                        class="flex overflow-hidden rounded-2xl bg-white shadow-md shadow-slate-300">
                        <!-- Kotak tarikh di kiri -->
                        <span
                            class="flex w-[60px] shrink-0 flex-col items-center justify-center bg-gradient-to-b from-[#3a86ff] to-[#1a5fd6] leading-none text-white">
                            <span class="text-[20px] font-bold tabular-nums">{{ String(tarikh(j).getDate()).padStart(2,
                                '0') }}</span>
                            <span class="mt-1 text-[10px] font-semibold uppercase tracking-[0.06em] text-white">{{
                                formatTarikh(j, { month: 'short' }) }}</span>
                        </span>
                        <span class="flex min-w-0 flex-1 items-center gap-3.5 px-4 py-3.5">
                            <span class="grid size-11 shrink-0 place-items-center rounded-full text-[16px] text-white"
                                :class="statusLaporan(j).jalur">
                                <font-awesome-icon :icon="statusLaporan(j).langkah === 3 ? 'check' : 'clock'" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline gap-1.5">
                                    <span class="text-[18px] font-bold leading-none tabular-nums">{{ peratus(j)
                                        }}%</span>
                                    <span class="truncate text-[13px] text-[#5a6a85]">{{ statusLaporan(j).baki }}</span>
                                </span>
                                <!-- Bar diisi ikut langkah pengesahan -->
                                <span class="mt-2 block h-2 overflow-hidden rounded-full bg-[#eef2f8]">
                                    <span class="block h-full rounded-full" :class="statusLaporan(j).jalur"
                                        :style="{ width: `${peratus(j)}%` }"></span>
                                </span>
                                <span class="mt-1.5 block truncate text-[11px] text-[#8a97ad]">{{ lokasi(j) }}</span>
                            </span>
                        </span>
                    </li>
                </ul>
                <p v-else
                    class="rounded-2xl bg-white px-4 py-4 text-[13px] text-[#5a6a85] shadow-[0_4px_12px_rgba(27,58,107,0.06)]">
                    Belum ada laporan.</p>
            </section>
        </main>

        <!-- Modal butiran tarikh -->
        <BottomSheet :buka="!!hariDipilih" :tajuk="tajukHariDipilih" @tutup="tutupHari">
            <template v-if="hariDipilih?.jadual">
                <div class="rounded-2xl bg-[#f4f8fe] px-4">
                    <div class="flex items-center justify-between gap-4 border-b border-[#e3ebf7] py-3">
                        <span class="text-[13px] text-[#5a6a85]">Bahagian</span>
                        <span class="text-right text-[14px] font-semibold">{{ hariDipilih.jadual.bahagian?.nama_bahagian
                            ?? hariDipilih.jadual.bahagian?.kod_bahagian ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-b border-[#e3ebf7] py-3">
                        <span class="text-[13px] text-[#5a6a85]">Aras</span>
                        <span class="text-[14px] font-semibold">{{ hariDipilih.jadual.aras ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <span class="text-[13px] text-[#5a6a85]">Waktu</span>
                        <span class="text-[14px] font-semibold">6.00 petang</span>
                    </div>
                </div>

                <!-- Status laporan / tindakan -->
                <div v-if="hariDipilih.jadual.laporan"
                    class="mt-3 flex items-center gap-3 rounded-2xl bg-[#f4f8fe] px-4 py-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-full text-white"
                        :class="statusLaporan(hariDipilih.jadual).jalur">
                        <font-awesome-icon :icon="statusLaporan(hariDipilih.jadual).langkah === 3 ? 'check' : 'clock'"
                            class="text-[13px]" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[14px] font-semibold">Laporan dihantar · {{ peratus(hariDipilih.jadual)
                        }}%</span>
                        <span class="block text-[12px] text-[#5a6a85]">{{ statusLaporan(hariDipilih.jadual).baki
                        }}</span>
                    </span>
                </div>
                <a v-else-if="hariDipilih.tarikh <= hariIni"
                    :href="`/user/laporan/mobile?jadual_id=${hariDipilih.jadual.id}`"
                    class="mt-3 flex h-12 items-center justify-center rounded-2xl bg-gradient-to-r from-[#3a86ff] to-[#1a5fd6] text-[15px] font-semibold text-white active:scale-[0.98] transition">
                    Isi Laporan Bertugas
                </a>
                <p v-else class="mt-3 rounded-2xl bg-[#f4f8fe] px-4 py-3 text-[13px] text-[#5a6a85]">
                    Laporan boleh diisi pada hari bertugas. {{ bakiHari(hariDipilih.jadual) }}.
                </p>
            </template>
            <div v-else class="flex flex-col items-center py-6 text-center">
                <img :src="IKON_TERTUNGGAK" alt="" aria-hidden="true" class="w-20 opacity-90">
                <p class="mt-3 text-[15px] font-semibold">Tiada tugas</p>
                <p class="mt-1 text-[13px] text-[#5a6a85]">Anda tidak dijadualkan bertugas pada tarikh ini.</p>
            </div>
        </BottomSheet>

        <!-- Modal amaran kata laluan: setiap kali log masuk selagi belum ditukar -->
        <BottomSheet :buka="modalAmaran && !!kataLaluan" tajuk="Keselamatan akaun" @tutup="modalAmaran = false">
            <div v-if="kataLaluan" class="pb-2">
                <div
                    class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#be123c] via-[#e11d48] to-[#fb7185] p-5 text-white">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"
                        class="pointer-events-none absolute -right-4 -bottom-6 w-[110px] text-white/15">
                        <rect x="4" y="11" width="16" height="10" rx="2" />
                        <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                    </svg>
                    <p class="relative text-[17px] font-semibold leading-tight">
                        {{ kataLaluan.dijana ? 'Tukar kata laluan anda' : 'Kata laluan hampir tamat' }}
                    </p>
                    <p class="relative mt-3 flex items-baseline gap-2">
                        <span class="text-[40px] font-bold leading-none tracking-[-0.04em] tabular-nums">{{ Math.max(kataLaluan.baki, 0) }}</span>
                        <span class="text-[13px] text-white/85">hari lagi · tamat {{ kataLaluan.tamat }}</span>
                    </p>
                </div>
                <p class="mt-4 text-[14px] leading-relaxed text-[#5a6a85]">
                    {{ kataLaluan.dijana
                        ? 'Anda log masuk menggunakan kata laluan dari e-mel. Sila tukar kepada kata laluan anda sendiri sebelum tarikh tamat.'
                        : 'Kata laluan anda akan tamat tidak lama lagi. Sila tukar sebelum tarikh tamat.' }}
                </p>
                <a href="/profile"
                    class="mt-5 flex h-12 items-center justify-center rounded-2xl bg-[#e11d48] text-[15px] font-semibold text-white active:scale-[0.98] transition">
                    Tukar kata laluan
                </a>
                <button type="button" @click="modalAmaran = false"
                    class="mt-2 flex h-12 w-full items-center justify-center rounded-2xl text-[15px] font-semibold text-[#5a6a85] active:scale-[0.98] transition">
                    Ingatkan kemudian
                </button>
            </div>
        </BottomSheet>

        <HiasanBawah />
        <MobileBottomNav aktif="home" />
    </div>
</template>
