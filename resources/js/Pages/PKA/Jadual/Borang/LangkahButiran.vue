<script setup>
// Langkah B: aras, tarikh (harian) / minggu (mingguan), pegawai ganti & e-mel
import { computed } from 'vue'
import InputTarikh from '../../../Components/InputTarikh.vue'
import { BULAN_PENDEK, HARI_PENDEK, ddmmyyyy, dariYmd, labelMinggu, namaPendek, toYmd } from './utiliti'
import { useBorangJadual } from './useBorangJadual'

const {
    props, isMingguan, isEdit, today, monday, form, bahagianId, senaraiGanti, tarikhPentas,
    intaiTarikhMasuk, intaiTarikhKeluar,
} = useBorangJadual()

const arasTunggal = computed(() => props.senaraiAras.length === 1)
const bulanPentas = computed(() => tarikhPentas.value?.bulan?.split(' ')[0])

// Jalur tarikh: 14 hari akan datang
const hariPilihan = Array.from({ length: 14 }, (_, i) => {
    const d = new Date(today)
    d.setDate(today.getDate() + i)
    return {
        ymd: toYmd(d),
        hari: i === 0 ? 'Hari ini' : HARI_PENDEK[d.getDay()],
        hb: d.getDate(),
        bulan: BULAN_PENDEK[d.getMonth()],
        rehat: d.getDay() === 0 || d.getDay() === 6,
    }
})
const tarikhLuarJalur = computed(() => !!form.tarikh && !hariPilihan.some(h => h.ymd === form.tarikh))

// Jalur minggu: 8 minggu bermula minggu ini
const mingguPilihan = Array.from({ length: 8 }, (_, i) => {
    const m = new Date(monday)
    m.setDate(monday.getDate() + i * 7)
    const j = new Date(m)
    j.setDate(m.getDate() + 4)
    return {
        ymd: toYmd(m),
        label: i === 0 ? 'Minggu ini' : labelMinggu(m),
        julat: `${m.getDate()}–${j.getDate()}`,
        bulan: BULAN_PENDEK[m.getMonth()],
    }
})
const mingguLuarJalur = computed(() => !!form.tarikh_mula && !mingguPilihan.some(m => m.ymd === form.tarikh_mula))
const julatDipilih = computed(() => {
    if (!form.tarikh_mula) return ''
    const m = dariYmd(form.tarikh_mula)
    const j = form.tarikh_tamat ? dariYmd(form.tarikh_tamat) : m
    return `${m.getDate()}–${j.getDate()}`
})
</script>

<template>
    <div class="baris-baris">
        <!-- Aras -->
        <div v-if="arasTunggal" class="sel">
            <span class="sel-label">Aras</span>
            <span class="ml-auto inline-flex items-center gap-1.5 text-[15px] text-[#6B6675] dark:text-[#8F8AA8]">
                Aras {{ form.aras }}
                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                    aria-label="Dikunci">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
            </span>
        </div>
        <div v-else class="sel sel-pil">
            <span class="sel-label">Aras</span>
            <div class="cip-baris" role="radiogroup" aria-label="Aras">
                <button v-for="ar in props.senaraiAras" :key="ar" type="button" role="radio"
                    :aria-checked="form.aras === ar" :class="['cip-bhg tekan', { aktif: form.aras === ar }]"
                    @click="form.aras = ar">
                    <span class="cip-bhg-titik" aria-hidden="true"></span>Aras {{ ar }}
                </button>
            </div>
            <input :value="form.aras" required tabindex="-1" aria-hidden="true" class="input-tersembunyi">
        </div>

        <!-- HARIAN -->
        <div v-if="!isMingguan" class="sel sel-tarikh">
            <div class="flex w-full items-center gap-3">
                <span class="sel-label">Tarikh tugas</span>
                <div class="medan-tarikh ml-auto">
                    <InputTarikh v-model="form.tarikh" placeholder="Tarikh lain" required />
                </div>
            </div>
            <div class="jalur" role="listbox" aria-label="Pilih tarikh pantas">
                <button v-for="h in hariPilihan" :key="h.ymd" type="button" role="option"
                    :aria-selected="form.tarikh === h.ymd" @click="form.tarikh = h.ymd"
                    @pointerenter="intaiTarikhMasuk($event, h.ymd)" @pointerleave="intaiTarikhKeluar"
                    :class="['hari tekan', { pilih: form.tarikh === h.ymd, rehat: h.rehat }]">
                    <span class="hari-nama">{{ h.hari }}</span>
                    <span class="hari-hb">{{ h.hb }}</span>
                    <span class="hari-bulan">{{ h.bulan }}</span>
                </button>
                <span v-if="tarikhLuarJalur" class="hari pilih hari-lain">
                    <span class="hari-nama">Dipilih</span>
                    <span class="hari-hb">{{ tarikhPentas?.hb }}</span>
                    <span class="hari-bulan">{{ bulanPentas }}</span>
                </span>
            </div>
        </div>

        <!-- MINGGUAN: pilih minggu terus, tarikh mula/tamat, bulan & minggu diisi automatik -->
        <div v-if="isMingguan" class="sel sel-tarikh">
            <div class="flex w-full items-center gap-3">
                <span class="sel-label">Minggu bertugas</span>
                <div class="medan-tarikh ml-auto">
                    <InputTarikh v-model="form.tarikh_mula" placeholder="Minggu lain" required />
                </div>
            </div>
            <div class="jalur" role="listbox" aria-label="Pilih minggu pantas">
                <button v-for="m in mingguPilihan" :key="m.ymd" type="button" role="option"
                    :aria-selected="form.tarikh_mula === m.ymd" @click="form.tarikh_mula = m.ymd"
                    :class="['hari hari-minggu tekan', { pilih: form.tarikh_mula === m.ymd }]">
                    <span class="hari-nama">{{ m.label }}</span>
                    <span class="hari-hb">{{ m.julat }}</span>
                    <span class="hari-bulan">{{ m.bulan }}</span>
                </button>
                <span v-if="mingguLuarJalur" class="hari hari-minggu pilih hari-lain">
                    <span class="hari-nama">Dipilih</span>
                    <span class="hari-hb">{{ julatDipilih }}</span>
                    <span class="hari-bulan">{{ bulanPentas }}</span>
                </span>
            </div>
            <Transition name="pudar" mode="out-in">
                <p v-if="form.tarikh_mula" :key="form.tarikh_mula" class="nota-minggu">
                    <span class="titik bg-[var(--aksen)]"></span>
                    {{ form.minggu }}, Isnin {{ ddmmyyyy(form.tarikh_mula) }} hingga
                    Jumaat {{ ddmmyyyy(form.tarikh_tamat) }}
                </p>
            </Transition>
        </div>

        <!-- Wakil / pegawai ganti (Demo SPB 9/12/2026 perkara 5): wakil boleh mengisi, mengemas kini
             dan menghantar LPB kepada PPKJ bagi pihak pegawai bertugas (orang terakhir pada hari itu) -->
        <div class="sel sel-pil">
            <span class="sel-label">Wakil / pegawai ganti <span class="font-normal text-[#9A95A3]">(pilihan)</span></span>
            <p class="-mt-1 mb-2 text-[12px] text-[#9A95A3]">Wakil boleh menghantar laporan kepada PPKJ bagi pihak pegawai bertugas. Tugas tetap direkod atas nama pegawai bertugas.</p>
            <div v-if="bahagianId" class="cip-baris" role="radiogroup" aria-label="Wakil / pegawai ganti">
                <button type="button" role="radio" :aria-checked="!form.pegawai_ganti_nokp"
                    :class="['cip-bhg tekan', { aktif: !form.pegawai_ganti_nokp }]"
                    @click="form.pegawai_ganti_nokp = ''">
                    <span class="cip-bhg-titik" aria-hidden="true"></span>Tiada
                </button>
                <button v-for="p in senaraiGanti" :key="p.nokp" type="button" role="radio"
                    :aria-checked="form.pegawai_ganti_nokp === p.nokp"
                    :class="['cip-bhg tekan', { aktif: form.pegawai_ganti_nokp === p.nokp }]"
                    :title="`${p.name} · ${p.jawatan} · ${p.gred}`" @click="form.pegawai_ganti_nokp = p.nokp">
                    <span class="cip-bhg-titik" aria-hidden="true"></span>{{ namaPendek(p.name) }}
                </button>
            </div>
            <p v-else class="text-[14px] text-[#9A95A3]">Pilih pegawai bertugas dahulu.</p>
        </div>

        <!-- E-mel (mod edit) -->
        <label v-if="isEdit" class="sel cursor-pointer">
            <span class="sel-label">Hantar e-mel makluman kemas kini</span>
            <input v-model="form.hantar_emel" type="checkbox" class="suis ml-auto">
        </label>
    </div>
</template>
