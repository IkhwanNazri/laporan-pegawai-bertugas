<script setup>
// Pratonton Lampiran rasmi (A harian / B mingguan), dikecilkan supaya muat skrin
import { computed, ref, watch } from 'vue'
import { HARI, NAMA_BULAN_PENUH, fmtJnY, isninBagi, toYmd } from './utiliti'
import { useBorangJadual } from './useBorangJadual'
import { useMuatKertas } from './useMuatKertas'

const {
    props, isMingguan, today, form, bahagianId, pegawaiPapar, pegawaiGanti, intaiTarikh, langkah,
} = useBorangJadual()

// ---------------- Bulan dipapar ----------------
const tarikhBorang = () => (isMingguan ? form.tarikh_mula : form.tarikh)
const bulanPapar = ref((tarikhBorang() || toYmd(today)).slice(0, 7))
// Ikut bulan tarikh yang dipilih dalam borang
watch(tarikhBorang, (ymd) => { if (ymd) bulanPapar.value = ymd.slice(0, 7) })

const tukarBulan = (n) => {
    const [y, m] = bulanPapar.value.split('-').map(Number)
    const d = new Date(y, m - 1 + n, 1)
    bulanPapar.value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}
const labelBulanPapar = computed(() => {
    const [y, m] = bulanPapar.value.split('-').map(Number)
    return `${NAMA_BULAN_PENUH[m - 1]} ${y}`
})

// ---------------- Data lampiran ----------------
const bahagianLampiran = computed(() => pegawaiPapar.value?.bahagian_id ?? bahagianId.value ?? '')
const namaBahagianLampiran = computed(() => props.bahagians.find(b => b.id === bahagianLampiran.value)?.nama ?? '')
const urlLihatPenuh = computed(() => '/pka/jadual/cetak?' + new URLSearchParams(Object.entries({
    bulan: bulanPapar.value, bahagian: bahagianLampiran.value, aras: form.aras, jenis: isMingguan ? 'mingguan' : 'harian',
}).filter(([, v]) => v)).toString())

const sepadanAras = (j) => !form.aras || j.aras === String(form.aras)
const jadualLampiran = computed(() => props.jadualSedia.filter(j => j.bahagian_id === bahagianLampiran.value && sepadanAras(j)))
const kePegawai = (j) => ({ id: j.id, nama: j.pegawai ?? '-', jawatan: j.jawatan, gred: j.gred, telefon: j.telefon, ganti: j.ganti })
const pegawaiDraf = computed(() => {
    const p = pegawaiPapar.value
    if (!p) return null
    return { id: 'draf', draf: true, nama: p.name, jawatan: p.jawatan, gred: p.gred, telefon: '', ganti: pegawaiGanti.value?.name ?? null }
})

// Lampiran A: setiap hari bekerja; jadual harian hari itu + jadual mingguan yang meliputinya
const barisHarian = (awal, akhir, draf) => {
    const baris = []
    const tarikhDraf = intaiTarikh.value || form.tarikh
    for (let d = new Date(awal); d <= akhir; d.setDate(d.getDate() + 1)) {
        if (d.getDay() === 0 || d.getDay() === 6) continue
        const ymd = toYmd(d)
        const senarai = jadualLampiran.value
            .filter(j => j.jenis === 'mingguan' ? (j.tarikh_mula <= ymd && ymd <= j.tarikh_tamat) : j.tarikh === ymd)
            .map(kePegawai)
        if (draf && ymd === tarikhDraf) senarai.unshift(draf)
        baris.push({ kunci: ymd, ymd, boleh: true, tarikh: `${fmtJnY(d)} (${HARI[d.getDay()]})`, pegawai: senarai })
    }
    return baris
}

// Lampiran B: minggu Isnin-Jumaat yang hari Jumaatnya dalam bulan itu
const barisMingguan = (awal, akhir, draf) => {
    const baris = []
    const isnin = isninBagi(awal)
    const jumaatPertama = new Date(isnin); jumaatPertama.setDate(isnin.getDate() + 4)
    if (jumaatPertama < awal) isnin.setDate(isnin.getDate() + 7)
    let bil = 1
    while (true) {
        const jumaat = new Date(isnin); jumaat.setDate(isnin.getDate() + 4)
        if (jumaat > akhir) break
        const mula = toYmd(isnin), tamat = toYmd(jumaat)
        const senarai = jadualLampiran.value
            .filter(j => j.jenis === 'mingguan' && (j.tarikh_mula ?? j.tarikh) <= tamat && (j.tarikh_tamat ?? j.tarikh) >= mula)
            .map(kePegawai)
        if (draf && form.tarikh_mula && form.tarikh_mula <= tamat && (form.tarikh_tamat || form.tarikh_mula) >= mula) senarai.unshift(draf)
        baris.push({ kunci: mula, ymd: mula, boleh: true, minggu: `MINGGU ${bil++}`, tarikh: `${fmtJnY(isnin)} – ${fmtJnY(jumaat)}`, pegawai: senarai })
        isnin.setDate(isnin.getDate() + 7)
    }
    return baris
}

const barisLampiran = computed(() => {
    const [y, m] = bulanPapar.value.split('-').map(Number)
    const awal = new Date(y, m - 1, 1)
    const akhir = new Date(y, m, 0)
    return isMingguan ? barisMingguan(awal, akhir, pegawaiDraf.value) : barisHarian(awal, akhir, pegawaiDraf.value)
})

// Tekan baris lampiran = pilih tarikh/minggu itu
const pilihBarisLampiran = (r) => {
    if (isMingguan) form.tarikh_mula = r.ymd
    else form.tarikh = r.ymd
}

// ---------------- Muat skrin ----------------
const besarkanLampiran = ref(false)
const { pentasLampiran, kertasEl, skalaKertas, tinggiKertas } = useMuatKertas(
    besarkanLampiran,
    [barisLampiran, bulanPapar, bahagianLampiran, besarkanLampiran, langkah],
)
</script>

<template>
    <section class="lg:col-span-2 xl:col-span-1 kad kad-lampiran masuk" style="--tunda: 220ms">
        <header class="lampiran-kepala">
            <div class="min-w-0">
                <p class="label"><span class="titik bg-[var(--aksen)]"></span>Pratonton {{ isMingguan ? 'Lampiran B' :
                    'Lampiran A' }}</p>
                <h2 class="tajuk">{{ labelBulanPapar }}</h2>
                <p class="huraian truncate">
                    {{ namaBahagianLampiran || 'Pilih pegawai dahulu' }}{{ form.aras ? ` · Aras ${form.aras}` : '' }}
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-1.5">
                <button type="button" class="nav-bulan tekan" @click="tukarBulan(-1)" aria-label="Bulan sebelum">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                    </svg>
                </button>
                <button type="button" class="nav-bulan tekan" @click="tukarBulan(1)" aria-label="Bulan seterusnya">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
                <button type="button" class="butang-ikon-saiz tekan" :aria-pressed="besarkanLampiran"
                    :aria-label="besarkanLampiran ? 'Muat skrin' : 'Saiz penuh'"
                    :title="besarkanLampiran ? 'Muat skrin' : 'Saiz penuh'"
                    @click="besarkanLampiran = !besarkanLampiran">
                    <!-- Silang-pudar: ikon besarkan <-> kecilkan -->
                    <svg class="ikon-saiz" :class="{ tampak: !besarkanLampiran }" fill="none" viewBox="0 0 24 24"
                        stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                    </svg>
                    <svg class="ikon-saiz" :class="{ tampak: besarkanLampiran }" fill="none" viewBox="0 0 24 24"
                        stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 9V4.5M9 9H4.5M9 9 3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5 5.25 5.25" />
                    </svg>
                </button>
                <a :href="urlLihatPenuh" target="_blank" rel="noopener" class="butang-buka tekan">
                    Paparan penuh
                    <svg class="anak-panah size-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>
            </div>
        </header>

        <div ref="pentasLampiran" class="pentas pentas-lampiran">
            <Transition name="pudar" mode="out-in">
                <div :key="`${bulanPapar}-${bahagianLampiran}`" class="kertas-bingkai"
                    :style="{ height: tinggiKertas ? `${tinggiKertas}px` : null }">
                    <div ref="kertasEl" class="kertas" :style="{ transform: `translateX(-50%) scale(${skalaKertas})` }">
                        <p class="k-ruj">Ruj.: KPN.BKP.PA.100-1/7/1 (3)</p>
                        <p class="k-lampiran">LAMPIRAN {{ isMingguan ? 'B' : 'A' }}</p>
                        <p class="k-tajuk">{{ isMingguan ? 'JADUAL PEGAWAI BERTUGAS' : 'JADUAL SISTEM PEGAWAI BERTUGAS'
                            }}<br>KEMENTERIAN PERPADUAN NEGARA</p>

                        <table class="k-medan">
                            <tr>
                                <td class="k-label">Bahagian/ Unit</td>
                                <td class="k-titik">:</td>
                                <td class="k-isi">{{ namaBahagianLampiran.toUpperCase() }}</td>
                            </tr>
                            <tr>
                                <td class="k-label">Aras</td>
                                <td class="k-titik">:</td>
                                <td class="k-isi">{{ form.aras }}</td>
                            </tr>
                        </table>

                        <table class="k-kotak">
                            <tr>
                                <td colspan="2">JADUAL BERTUGAS (PENGGILIRAN SECARA {{ isMingguan ? 'MINGGUAN' : 'HARIAN'
                                    }})</td>
                            </tr>
                            <tr>
                                <td class="w-[60px] border-r-0">BULAN</td>
                                <td class="border-l-0">: &nbsp;{{ labelBulanPapar.toUpperCase() }}</td>
                            </tr>
                        </table>

                        <table class="k-jadual" :class="{ 'k-b': isMingguan }">
                            <thead>
                                <tr>
                                    <th rowspan="2" :style="{ width: isMingguan ? '84px' : '40px' }">{{ isMingguan ?
                                        'MINGGU' : 'BIL' }}</th>
                                    <th rowspan="2" :style="{ width: isMingguan ? '150px' : '140px' }">TARIKH</th>
                                    <th colspan="2">MAKLUMAT PEGAWAI BERTUGAS</th>
                                </tr>
                                <tr>
                                    <th class="k-sub">Nama Pegawai / Jawatan</th>
                                    <th class="k-sub" style="width: 100px;">No. Telefon</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(r, i) in barisLampiran" :key="r.kunci"
                                    :class="{ 'k-draf': r.pegawai.some(x => x.draf), 'k-pilih': r.boleh }"
                                    @click="r.boleh && pilihBarisLampiran(r)">
                                    <td :class="isMingguan ? 'k-minggu' : 'k-bil'">{{ isMingguan ? r.minggu : `${i +
                                        1}.` }}</td>
                                    <td class="k-tarikh">{{ r.tarikh }}</td>
                                    <td>
                                        <div v-for="x in r.pegawai" :key="x.id" class="k-pegawai">
                                            {{ x.nama }}<span v-if="x.jawatan" class="k-jawatan"> / {{ x.jawatan
                                                }}<template v-if="x.gred"> ({{ x.gred }})</template></span>
                                            <span v-if="x.draf" class="lencana-baru ml-1.5 align-middle">Baru</span>
                                            <div v-if="x.ganti" class="k-ganti">Pengganti: {{ x.ganti }}</div>
                                        </div>
                                    </td>
                                    <td>
                                        <div v-for="x in r.pegawai" :key="x.id" class="k-pegawai">{{ x.telefon || '' }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <p class="k-disediakan">Jadual disediakan oleh: Pegawai Keselamatan Aras (PKA)</p>
                    </div>
                </div>
            </Transition>
        </div>
    </section>
</template>
