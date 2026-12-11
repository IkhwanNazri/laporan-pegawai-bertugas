<script setup>
/**
 * Tetapan > Peringatan automatik (PKA).
 * Sistem e-mel pegawai bertugas N hari bekerja sebelum tarikh tugas, pada masa dipilih.
 * Dijalankan oleh command `jadual:peringatan-auto` (setiap 30 minit, hari bekerja).
 */
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
    tetapan: { type: Object, required: true }, // { aktif, hari_sebelum, masa, terakhir }
    akanDatang: { type: Array, default: () => [] }, // [{ id, pegawai, jenis, tugas, hantar, sudah }]
})

const borang = useForm({
    aktif: !!props.tetapan.aktif,
    hari_sebelum: Number(props.tetapan.hari_sebelum ?? 1),
    masa: props.tetapan.masa ?? '16:00',
})
const simpan = () => borang.patch('/tetapan/peringatan', { preserveScroll: true, onSuccess: () => borang.defaults() })

const PILIHAN_HARI = [
    { nilai: 0, label: 'Hari tugas' },
    { nilai: 1, label: '1 hari' },
    { nilai: 2, label: '2 hari' },
    { nilai: 3, label: '3 hari' },
]

// 07:00 hingga 17:30, setiap 30 minit
const SLOT_MASA = Array.from({ length: 22 }, (_, i) => {
    const jam = 7 + Math.floor(i / 2)
    return `${String(jam).padStart(2, '0')}:${i % 2 ? '30' : '00'}`
})
const labelMasa = (hhmm) => {
    const [j, m] = hhmm.split(':').map(Number)
    const tempoh = j < 12 ? 'pagi' : j < 14 ? 'tengah hari' : 'petang'
    return `${j > 12 ? j - 12 : j}:${String(m).padStart(2, '0')} ${tempoh}`
}

const NAMA_HARI = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu']
const pad = (n) => String(n).padStart(2, '0')
const keTarikh = (ymd) => { const [y, m, d] = ymd.split('-').map(Number); return new Date(y, m - 1, d) }
const fmt = (t) => `${pad(t.getDate())}/${pad(t.getMonth() + 1)}/${t.getFullYear()}`

// Tolak N hari bekerja (langkau Sabtu & Ahad), sama seperti subWeekdays di server
const tolakHariBekerja = (ymd, n) => {
    const t = keTarikh(ymd)
    for (let baki = n; baki > 0;) {
        t.setDate(t.getDate() - 1)
        if (t.getDay() !== 0 && t.getDay() !== 6) baki--
    }
    return t
}

// Contoh ayat: "Pegawai yang bertugas pada Isnin menerima e-mel pada Jumaat, 4:00 petang."
const ringkasan = computed(() => {
    const isnin = '2026-12-14' // sebarang Isnin sebagai contoh
    const hantar = tolakHariBekerja(isnin, borang.hari_sebelum)
    const bila = borang.hari_sebelum === 0 ? 'pada hari yang sama' : `pada ${NAMA_HARI[hantar.getDay()]}`
    return `Pegawai yang bertugas pada Isnin menerima e-mel ${bila}, ${labelMasa(borang.masa)}.`
})

const senarai = computed(() => props.akanDatang.map(j => ({
    ...j,
    tugasFmt: fmt(keTarikh(j.tugas)),
    hantarFmt: fmt(tolakHariBekerja(j.tugas, borang.hari_sebelum)),
})))

const terakhir = computed(() => {
    const t = props.tetapan.terakhir
    if (!t?.pada) return null
    const [tarikh, masa] = t.pada.split(' ')
    return `${fmt(keTarikh(tarikh))}, ${labelMasa(masa.slice(0, 5))} · ${t.dihantar} daripada ${t.jumlah} e-mel dihantar`
})
</script>

<template>
    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
        <form @submit.prevent="simpan" class="kad-kaca p-6">
            <div class="flex items-start justify-between gap-6">
                <div>
                    <h2 class="text-[17px] font-semibold">Peringatan automatik</h2>
                    <p class="mt-1 text-[13px] text-[#6B6680]">Sistem menghantar e-mel jadual kepada pegawai bertugas sebelum tarikh tugas. Setiap jadual diperingatkan sekali sahaja.</p>
                </div>
                <button type="button" role="switch" :aria-checked="borang.aktif" aria-label="Hidupkan peringatan automatik"
                    @click="borang.aktif = !borang.aktif"
                    :class="['relative shrink-0 w-12 h-7 rounded-full transition-colors', borang.aktif ? 'bg-purple-900' : 'bg-gray-300']">
                    <span :class="['absolute top-0.5 left-0.5 w-6 h-6 rounded-full bg-white shadow-sm transition-transform', borang.aktif && 'translate-x-5']"></span>
                </button>
            </div>

            <fieldset :disabled="!borang.aktif" :class="['mt-6 divide-y divide-[#ECE8F6] transition-opacity', !borang.aktif && 'opacity-50']">
                <div class="flex flex-wrap items-center justify-between gap-3 py-4">
                    <div>
                        <p class="text-[14px] font-medium">Bila dihantar</p>
                        <p class="text-[12px] text-[#8E89A6]">Hari bekerja sebelum tugas. Sabtu dan Ahad tidak dikira.</p>
                    </div>
                    <div class="flex gap-1 p-1 rounded-xl bg-[#F1EFF6]" role="radiogroup" aria-label="Bila dihantar">
                        <button v-for="p in PILIHAN_HARI" :key="p.nilai" type="button" role="radio"
                            :aria-checked="borang.hari_sebelum === p.nilai" @click="borang.hari_sebelum = p.nilai"
                            :class="['h-8 px-3 rounded-lg text-[13px] font-medium transition-colors',
                                borang.hari_sebelum === p.nilai ? 'bg-white text-purple-900 shadow-sm' : 'text-[#6B6680] hover:text-[#1E1B3A]']">
                            {{ p.label }}
                        </button>
                    </div>
                </div>

                <label class="flex flex-wrap items-center justify-between gap-3 py-4">
                    <span>
                        <span class="block text-[14px] font-medium">Masa</span>
                        <span class="block text-[12px] text-[#8E89A6]">Waktu Malaysia</span>
                    </span>
                    <select v-model="borang.masa" class="kawalan-elok !w-44">
                        <option v-for="s in SLOT_MASA" :key="s" :value="s">{{ labelMasa(s) }}</option>
                    </select>
                </label>
                <p v-if="borang.errors.masa" class="pb-2 text-[12px] text-red-600">{{ borang.errors.masa }}</p>
            </fieldset>

            <p class="mt-2 rounded-xl bg-[#F7F5FB] px-4 py-3 text-[13px] text-[#4B4560]">
                {{ borang.aktif ? ringkasan : 'Peringatan automatik dimatikan. Anda masih boleh hantar peringatan secara manual dari halaman Jadual.' }}
            </p>

            <div class="mt-6 flex items-center justify-between gap-3">
                <p class="text-[12px] text-[#8E89A6]">
                    <template v-if="terakhir">Kali terakhir dijalankan: {{ terakhir }}</template>
                </p>
                <button type="submit" :disabled="borang.processing || !borang.isDirty"
                    class="h-10 px-5 rounded-full bg-purple-900 text-white text-[13px] font-medium hover:bg-purple-800 disabled:opacity-50">
                    Simpan
                </button>
            </div>
        </form>

        <aside class="kad-kaca p-6">
            <h2 class="text-[15px] font-semibold">Jadual akan datang</h2>
            <p class="mt-1 text-[12px] text-[#8E89A6]">Bila e-mel peringatan akan dihantar, ikut tetapan di sebelah.</p>

            <ul v-if="senarai.length" class="mt-4 divide-y divide-[#ECE8F6]">
                <li v-for="j in senarai" :key="j.id" class="py-3">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-[14px] font-medium truncate">{{ j.pegawai ?? '-' }}</p>
                        <p class="shrink-0 text-[13px] tabular-nums text-[#6B6680]">{{ j.tugasFmt }}</p>
                    </div>
                    <p class="mt-0.5 flex items-center gap-1.5 text-[12px] text-[#8E89A6]">
                        <span :class="['w-1.5 h-1.5 rounded-full', j.sudah ? 'bg-green-600' : borang.aktif ? 'bg-amber-500' : 'bg-gray-300']" aria-hidden="true"></span>
                        <template v-if="j.sudah">Peringatan sudah dihantar</template>
                        <template v-else-if="borang.aktif">Peringatan: {{ j.hantarFmt }}, {{ labelMasa(borang.masa) }}</template>
                        <template v-else>Tiada peringatan automatik</template>
                        <span class="capitalize">· {{ j.jenis }}</span>
                    </p>
                </li>
            </ul>
            <p v-else class="mt-4 text-[13px] text-[#8E89A6]">Tiada jadual akan datang di aras anda.</p>
        </aside>
    </div>
</template>
