<script setup>
/**
 * Jadual tugas Pegawai Bertugas (mobile).
 * - Kalendar bulanan: titik pada hari bertugas (mingguan ditanda setiap hari bekerja Isnin-Jumaat)
 * - Senarai Akan Datang / Lepas, butiran dalam BottomSheet
 * Data: prop `senarai` dari JadualUserController@index.
 */
import { computed, ref } from 'vue'
import BottomSheet from '../../Components/BottomSheet.vue'
import HiasanBawah from '../../Components/HiasanBawah.vue'
import MobileBottomNav from '../../Components/MobileBottomNav.vue'
import PilihPengganti from './PilihPengganti.vue'
import JadualAras from './JadualAras.vue'

const props = defineProps({
    senarai: { type: Array, default: () => [] },
    calonPengganti: { type: Object, default: () => ({}) },
    jadualAras: { type: Object, default: null },
})

// ---------------- Tarikh ----------------
const keTarikh = (s) => { const [y, m, d] = String(s).slice(0, 10).split('-').map(Number); return new Date(y, m - 1, d) }
const kunci = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const hariIni = new Date(); hariIni.setHours(0, 0, 0, 0)

const fmt = (d, opsyen) => d.toLocaleDateString('ms-MY', opsyen)
const fmtPendek = (d) => fmt(d, { day: 'numeric', month: 'short' })
const julatJadual = (j) => j.jenis === 'mingguan'
    ? `${fmtPendek(keTarikh(j.tarikh_mula))} – ${fmt(keTarikh(j.tarikh_tamat), { day: 'numeric', month: 'short', year: 'numeric' })}`
    : fmt(keTarikh(j.tarikh), { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })

// Hari bekerja yang diliputi setiap jadual (mingguan: Isnin-Jumaat dalam julat)
const hariBertugas = (j) => {
    const hasil = []
    const d = keTarikh(j.tarikh_mula), akhir = keTarikh(j.tarikh_tamat)
    for (; d <= akhir; d.setDate(d.getDate() + 1)) {
        if (j.jenis === 'harian' || (d.getDay() !== 0 && d.getDay() !== 6)) hasil.push(kunci(d))
    }
    return hasil
}

const ikutHari = computed(() => {
    const peta = new Map()
    props.senarai.forEach(j => hariBertugas(j).forEach(k => peta.set(k, [...(peta.get(k) ?? []), j])))
    return peta
})

// ---------------- Kalendar bulanan ----------------
const bulanPapar = ref(new Date(hariIni.getFullYear(), hariIni.getMonth(), 1))
const tukarBulan = (n) => { bulanPapar.value = new Date(bulanPapar.value.getFullYear(), bulanPapar.value.getMonth() + n, 1) }
const labelBulan = computed(() => fmt(bulanPapar.value, { month: 'long', year: 'numeric' }))
const NAMA_HARI = ['Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab', 'Ahd']

const selKalendar = computed(() => {
    const awal = bulanPapar.value
    const offset = (awal.getDay() + 6) % 7 // Isnin = 0
    const bilHari = new Date(awal.getFullYear(), awal.getMonth() + 1, 0).getDate()
    const sel = Array.from({ length: offset }, () => null)
    for (let i = 1; i <= bilHari; i++) {
        const d = new Date(awal.getFullYear(), awal.getMonth(), i)
        const jadual = ikutHari.value.get(kunci(d)) ?? []
        sel.push({
            d, nombor: i, jadual,
            hariIni: d.getTime() === hariIni.getTime(),
            hujungMinggu: d.getDay() === 0 || d.getDay() === 6,
            mingguan: jadual.some(j => j.jenis === 'mingguan'),
        })
    }
    return sel
})
const tugasBulanIni = computed(() => selKalendar.value.filter(s => s?.jadual.length).length)

// ---------------- Senarai ----------------
const tab = ref('akan')
const akanDatang = computed(() => props.senarai.filter(j => keTarikh(j.tarikh_tamat) >= hariIni))
const lepas = computed(() => props.senarai.filter(j => keTarikh(j.tarikh_tamat) < hariIni).reverse())
const senaraiTab = computed(() => tab.value === 'akan' ? akanDatang.value : lepas.value)
// Teks dalam script (bukan template) supaya formatter tidak memotong string ke baris baharu
const tajukKosong = computed(() => tab.value === 'akan' ? 'Tiada tugas akan datang' : 'Tiada tugas lepas')
const labelPegawaiLain = (j) => j.sebagai_pengganti ? 'Pegawai asal' : 'Pegawai pengganti'

const STATUS = {
    dalam_proses: { label: 'Menunggu semakan PKA', kelas: 'bg-amber-100 text-amber-700' },
    menunggu_pka: { label: 'Menunggu semakan PKA', kelas: 'bg-amber-100 text-amber-700' },
    dihantar_ppkj: { label: 'Disemak PPKJ', kelas: 'bg-blue-100 text-blue-700' },
    menunggu_tindakan_user: { label: 'Perlu tindakan anda', kelas: 'bg-red-100 text-red-700' },
    disahkan: { label: 'Disahkan', kelas: 'bg-emerald-100 text-emerald-700' },
    selesai: { label: 'Selesai', kelas: 'bg-emerald-100 text-emerald-700' },
    ditolak: { label: 'Ditolak', kelas: 'bg-red-100 text-red-700' },
}
// Mingguan: 1 hari = 1 laporan; status hanya dipapar bila tiada hari yang perlu diisi
const statusLaporan = (j) => j.boleh_isi ? null : j.status_laporan ? (STATUS[j.status_laporan] ?? { label: 'Dihantar', kelas: 'bg-blue-100 text-blue-700' }) : null
const bolehIsi = (j) => j.jenis === 'mingguan' ? j.boleh_isi : (!j.status_laporan && keTarikh(j.tarikh_mula) <= hariIni)
const lokasi = (j) => [`Aras ${j.aras}`, j.kod_bahagian].filter(Boolean).join(' · ')
const bakiHari = (j) => {
    const hari = Math.round((keTarikh(j.tarikh_mula) - hariIni) / 86400000)
    if (hari <= 0) return 'Sedang bertugas'
    return hari === 1 ? 'Esok' : `${hari} hari lagi`
}

// ---------------- Butiran ----------------
const dipilih = ref(null) // { tajuk, jadual: [] }
const bukaHari = (s) => {
    if (!s?.jadual.length) return
    dipilih.value = { tajuk: fmt(s.d, { weekday: 'long', day: 'numeric', month: 'long' }), jadual: s.jadual }
}
const bukaJadual = (j) => { dipilih.value = { tajuk: julatJadual(j), jadual: [j] } }
</script>

<template>
    <div
        class="relative isolate mx-auto min-h-[100dvh] w-full max-w-md overflow-x-hidden bg-[#f4f8fe] px-4 pb-36 font-jakarta text-[#0e1e3b] antialiased">
        <header class="flex items-center justify-between gap-3 pt-[max(env(safe-area-inset-top),20px)]">
            <a href="/dashboard" aria-label="Kembali ke dashboard"
                class="grid size-11 shrink-0 place-items-center rounded-full bg-white text-[#0e1e3b] shadow-[0_4px_12px_rgba(27,58,107,0.08)] active:scale-95">
                <font-awesome-icon icon="arrow-right" class="rotate-180" />
            </a>
            <span
                class="rounded-full bg-white px-4 py-2.5 text-[13px] font-semibold text-[#1a6bf0] shadow-[0_4px_12px_rgba(27,58,107,0.08)]">
                {{ akanDatang.length }} tugas akan datang
            </span>
        </header>

        <div class="relative mt-5 px-1">
            <span aria-hidden="true"
                class="pointer-events-none absolute -right-2 -top-4 select-none text-[110px] font-extrabold leading-none tracking-[-0.05em] text-[#0e1e3b]/[0.04]">Jadual</span>
            <h1 class="relative text-[44px] font-semibold leading-none tracking-[-0.04em]">Jadual tugas</h1>
            <p class="relative mt-2 text-[13px] text-[#5a6a85]">Waktu Bertugas 6.00 petang</p>
        </div>

        <!-- KALENDAR -->
        <section class="mt-5 rounded-3xl bg-white p-4 shadow-[0_4px_12px_rgba(27,58,107,0.06)]">
            <div class="flex items-center justify-between">
                <button type="button" @click="tukarBulan(-1)" aria-label="Bulan sebelum"
                    class="grid size-9 place-items-center rounded-full bg-[#f3f6fb] text-[#1f3a63] active:scale-95">
                    <font-awesome-icon icon="chevron-right" class="rotate-180 text-[13px]" />
                </button>
                <div class="text-center">
                    <p class="text-[16px] font-bold capitalize">{{ labelBulan }}</p>
                    <p class="text-[11px] text-[#5a6a85]">{{ tugasBulanIni }} hari bertugas</p>
                </div>
                <button type="button" @click="tukarBulan(1)" aria-label="Bulan seterusnya"
                    class="grid size-9 place-items-center rounded-full bg-[#f3f6fb] text-[#1f3a63] active:scale-95">
                    <font-awesome-icon icon="chevron-right" class="text-[13px]" />
                </button>
            </div>

            <div class="mt-3 grid grid-cols-7 text-center text-[11px] font-semibold text-[#8a97ad]">
                <span v-for="h in NAMA_HARI" :key="h" class="py-1">{{ h }}</span>
            </div>
            <div class="grid grid-cols-7 gap-y-1 text-center">
                <template v-for="(s, i) in selKalendar" :key="i">
                    <span v-if="!s"></span>
                    <button v-else type="button" @click="bukaHari(s)" :disabled="!s.jadual.length"
                        :aria-label="`${s.nombor}${s.jadual.length ? ', bertugas' : ''}`" :class="['relative mx-auto grid size-10 place-items-center rounded-full text-[14px] transition',
                            s.jadual.length
                                ? (s.mingguan ? 'bg-emerald-500 font-bold text-white active:scale-95' : 'bg-[#1a6bf0] font-bold text-white active:scale-95')
                                : (s.hujungMinggu ? 'text-[#c3cbd8]' : 'text-[#0e1e3b]'),
                            s.hariIni && !s.jadual.length ? 'ring-2 ring-[#1a6bf0] font-bold' : '',
                            s.hariIni && s.jadual.length ? 'ring-2 ring-offset-2 ring-[#0e1e3b]' : '']">
                        {{ s.nombor }}
                    </button>
                </template>
            </div>

            <div class="mt-3 flex items-center justify-center gap-4 text-[11px] text-[#5a6a85]">
                <span class="flex items-center gap-1.5"><span
                        class="size-2.5 rounded-full bg-[#1a6bf0]"></span>Harian</span>
                <span class="flex items-center gap-1.5"><span
                        class="size-2.5 rounded-full bg-emerald-500"></span>Mingguan</span>
                <span class="flex items-center gap-1.5"><span
                        class="size-2.5 rounded-full ring-2 ring-[#1a6bf0]"></span>Hari
                    ini</span>
            </div>
        </section>

        <!-- TAB -->
        <div :class="['mt-5 grid gap-1 rounded-2xl', jadualAras ? 'grid-cols-3' : 'grid-cols-2']" class="bg-white p-1 shadow-[0_4px_12px_rgba(27,58,107,0.06)]"
            role="tablist">
            <button
                v-for="t in [{ k: 'akan', l: 'Akan datang', n: akanDatang.length }, { k: 'lepas', l: 'Lepas', n: lepas.length },
                    ...(jadualAras ? [{ k: 'aras', l: 'Aras', n: jadualAras.senarai.length }] : [])]"
                :key="t.k" type="button" role="tab" :aria-selected="tab === t.k" @click="tab = t.k"
                :class="['rounded-xl py-2.5 text-[14px] font-semibold transition',
                    tab === t.k ? 'bg-gradient-to-r from-blue-600 to-violet-800 text-white shadow' : 'text-[#5a6a85]']">
                {{ t.l }} <span class="opacity-70">({{ t.n }})</span>
            </button>
        </div>

        <!-- Jadual sebulan bagi aras pegawai -->
        <JadualAras v-if="tab === 'aras' && jadualAras" :data="jadualAras" mobile />

        <!-- SENARAI -->
        <ul v-else-if="senaraiTab.length" class="mt-3 space-y-2.5">
            <li v-for="j in senaraiTab" :key="j.id">
                <button type="button" @click="bukaJadual(j)"
                    class="flex w-full items-stretch gap-3 rounded-2xl bg-white p-3 text-left shadow-[0_4px_12px_rgba(27,58,107,0.06)] active:scale-[0.99] transition">
                    <span
                        :class="['grid w-14 shrink-0 place-items-center rounded-xl py-2 text-center',
                            j.jenis === 'mingguan' ? 'bg-emerald-50 text-emerald-700' : 'bg-gradient-to-tr from-amber-500 to-amber-300 text-slate-800']">
                        <span>
                            <span class="block text-[20px] font-bold leading-none">{{ keTarikh(j.tarikh_mula).getDate()
                                }}</span>
                            <span class="mt-0.5 block text-[11px] font-semibold uppercase">{{
                                fmt(keTarikh(j.tarikh_mula), {
                                    month: 'short'
                                }) }}</span>
                        </span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-1.5">
                            <span
                                :class="['rounded-full px-2 py-0.5 text-[10px] font-bold uppercase',
                                    j.jenis === 'mingguan' ? 'bg-emerald-100 text-emerald-700' : 'bg-[#eaf2ff] text-[#1a6bf0]']">{{
                                        j.jenis }}</span>
                            <span v-if="j.sebagai_pengganti"
                                class="rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-bold uppercase text-violet-700">Pengganti</span>
                        </span>
                        <span class="mt-1 block truncate text-[15px] font-semibold">{{ lokasi(j) }}</span>
                        <span class="block truncate text-[12px] text-[#5a6a85]">{{ julatJadual(j) }}</span>
                        <span class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <span v-if="statusLaporan(j)"
                                :class="['rounded-full px-2 py-0.5 text-[11px] font-semibold', statusLaporan(j).kelas]">
                                {{ statusLaporan(j).label }}
                            </span>
                            <span v-else-if="bolehIsi(j)"
                                class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700">Laporan
                                belum
                                dihantar</span>
                            <span v-else class="text-[11px] font-semibold text-[#1a6bf0]">{{ bakiHari(j) }}</span>
                        </span>
                    </span>
                    <font-awesome-icon icon="chevron-right" class="self-center text-[12px] text-[#c3cbd8]" />
                </button>
            </li>
        </ul>
        <div v-else class="mt-10 flex flex-col items-center text-center">
            <font-awesome-icon icon="calendar-days" class="text-[40px] text-blue-500" />
            <p class="mt-3 text-[15px] font-semibold">{{ tajukKosong }}</p>
            <p class="mt-1 text-[13px] text-[#5a6a85]">Jadual disediakan oleh PKA bahagian anda.</p>
        </div>

        <!-- BUTIRAN -->
        <BottomSheet :buka="!!dipilih" :tajuk="dipilih?.tajuk ?? ''" @tutup="dipilih = null">
            <div v-for="j in dipilih?.jadual ?? []" :key="j.id" class="space-y-2 pb-2">
                <div class="flex items-center gap-1.5">
                    <span
                        :class="['rounded-full px-2 py-0.5 text-[10px] font-bold uppercase',
                            j.jenis === 'mingguan' ? 'bg-emerald-100 text-emerald-700' : 'bg-[#eaf2ff] text-[#1a6bf0]']">Jadual
                        {{ j.jenis }}</span>
                    <span v-if="j.sebagai_pengganti"
                        class="rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-bold uppercase text-violet-700">Anda
                        pengganti</span>
                </div>

                <dl class="divide-y divide-[#eef2f7] rounded-2xl bg-[#f3f6fb] px-4">
                    <div class="flex items-start gap-3 py-2.5">
                        <font-awesome-icon icon="calendar-days" class="mt-0.5 w-4 text-[#1f3a63]" />
                        <div>
                            <dt class="text-[11px] text-[#5a6a85]">Tarikh</dt>
                            <dd class="text-[14px] font-medium">{{ julatJadual(j) }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 py-2.5">
                        <font-awesome-icon icon="location-dot" class="mt-0.5 w-4 text-[#1f3a63]" />
                        <div>
                            <dt class="text-[11px] text-[#5a6a85]">Lokasi</dt>
                            <dd class="text-[14px] font-medium">Aras {{ j.aras }} · {{ j.bahagian ?? '-' }}</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 py-2.5">
                        <font-awesome-icon icon="clock" class="mt-0.5 w-4 text-[#1f3a63]" />
                        <div>
                            <dt class="text-[11px] text-[#5a6a85]">Waktu bertugas</dt>
                            <dd class="text-[14px] font-medium">6.00 petang</dd>
                        </div>
                    </div>
                    <div class="flex items-start gap-3 py-2.5">
                        <font-awesome-icon icon="user" class="mt-0.5 w-4 text-[#1f3a63]" />
                        <div>
                            <dt class="text-[11px] text-[#5a6a85]">{{ labelPegawaiLain(j) }}</dt>
                            <dd class="text-[14px] font-medium">{{ (j.sebagai_pengganti ? j.pegawai : j.pegawai_ganti)
                                ??
                                'Tiada' }}</dd>
                        </div>
                    </div>
                </dl>

                <PilihPengganti v-if="j.boleh_pilih_pengganti" mobile :jadual-id="j.id"
                    :calon="calonPengganti[j.bahagian_id] ?? []" :semasa="j.pegawai_ganti" />

                <p v-if="j.jenis === 'mingguan'" class="text-center text-[12px] font-medium text-[#5a6a85]">
                    {{ j.laporan_dihantar }}/{{ j.laporan_jumlah }} laporan harian dihantar
                </p>
                <p v-if="statusLaporan(j)"
                    :class="['rounded-xl px-3 py-2 text-center text-[13px] font-semibold', statusLaporan(j).kelas]">
                    Laporan: {{ statusLaporan(j).label }}
                </p>
                <a v-else-if="bolehIsi(j)" :href="`/user/laporan/mobile?jadual_id=${j.id}${j.tarikh_isi ? `&tarikh=${j.tarikh_isi}` : ''}`"
                    class="flex items-center justify-center gap-2 rounded-full bg-gradient-to-r from-blue-600 to-violet-800 py-3 text-[14px] font-semibold text-white active:scale-[0.99]">
                    Isi Laporan Bertugas <font-awesome-icon icon="arrow-right" />
                </a>
                <p v-else
                    class="rounded-xl bg-[#eaf2ff] px-3 py-2 text-center text-[13px] font-semibold text-[#1a6bf0]">
                    {{ bakiHari(j) }} · laporan boleh diisi pada hari bertugas
                </p>
            </div>
        </BottomSheet>

        <HiasanBawah />
        <MobileBottomNav aktif="jadual" />
    </div>
</template>
