<script setup>
/**
 * Jadual bertugas keseluruhan sebulan bagi aras pegawai (Demo SPB 9/12/2026 perkara 4).
 * data: { aras, bulan: 'Y-m', sebelum, selepas, senarai: [{ id, jenis, tarikh_mula, tarikh_tamat, pegawai, wakil, kod_bahagian, no_telefon, saya }] }
 */
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
    data: { type: Object, required: true },
    mobile: { type: Boolean, default: false },
})

const tajukBulan = computed(() => {
    const [y, m] = props.data.bulan.split('-').map(Number)
    return new Date(y, m - 1, 1).toLocaleDateString('ms-MY', { month: 'long', year: 'numeric' })
})
const fmt = (t) => new Date(t).toLocaleDateString('ms-MY', { weekday: 'short', day: 'numeric', month: 'short' })
const julat = (j) => (j.jenis === 'mingguan' ? `${fmt(j.tarikh_mula)} – ${fmt(j.tarikh_tamat)}` : fmt(j.tarikh_mula))
const tukarBulan = (bulan) => router.get(window.location.pathname, { bulan }, { preserveState: true, preserveScroll: true, only: ['jadualAras'] })
</script>

<template>
    <section :class="mobile ? 'mt-3' : 'kad-kaca p-6 mt-6'">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex items-center gap-2">
                <div v-if="!mobile" class="w-2 h-6 bg-purple-600 rounded-full"></div>
                <div>
                    <h3 :class="mobile ? 'text-[15px] font-bold' : 'text-base font-bold text-gray-800 uppercase'">
                        Jadual Aras {{ data.aras ?? '-' }}</h3>
                    <p class="text-xs text-gray-500">Semua pegawai bertugas di aras anda bagi bulan ini</p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" @click="tukarBulan(data.sebelum)" aria-label="Bulan sebelum"
                    class="w-8 h-8 grid place-items-center rounded-lg hover:bg-white/70 text-gray-700">‹</button>
                <span class="min-w-[120px] text-center text-sm font-semibold capitalize">{{ tajukBulan }}</span>
                <button type="button" @click="tukarBulan(data.selepas)" aria-label="Bulan seterusnya"
                    class="w-8 h-8 grid place-items-center rounded-lg hover:bg-white/70 text-gray-700">›</button>
            </div>
        </div>

        <p v-if="!data.aras" class="p-6 text-center text-sm text-gray-500">Aras anda belum ditetapkan. Hubungi PKA atau Admin.</p>

        <!-- Mobile: senarai kad -->
        <ul v-else-if="mobile && data.senarai.length" class="space-y-2">
            <li v-for="j in data.senarai" :key="j.id"
                :class="['rounded-2xl bg-white p-3 shadow-[0_4px_12px_rgba(27,58,107,0.06)]', j.saya && 'ring-2 ring-violet-500']">
                <p class="text-[12px] font-semibold text-[#5a6a85]">{{ julat(j) }} · {{ j.jenis === 'mingguan' ? 'Mingguan' : 'Harian' }}</p>
                <p class="mt-0.5 text-[14px] font-semibold uppercase">{{ j.pegawai }} <span v-if="j.saya" class="normal-case text-violet-600">(anda)</span></p>
                <p class="text-[12px] text-[#5a6a85]">{{ j.kod_bahagian ?? '-' }}<span v-if="j.wakil"> · Wakil: {{ j.wakil }}</span></p>
            </li>
        </ul>

        <!-- Desktop: jadual -->
        <div v-else-if="data.senarai.length" class="overflow-x-auto border border-gray-200 rounded-lg">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-xs text-gray-600 uppercase bg-white/40">
                        <th class="p-3">Tarikh</th>
                        <th class="p-3">Jenis</th>
                        <th class="p-3">Pegawai Bertugas</th>
                        <th class="p-3">Bahagian</th>
                        <th class="p-3">No Telefon</th>
                        <th class="p-3">Wakil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="j in data.senarai" :key="j.id" :class="j.saya ? 'bg-purple-50/70' : 'hover:bg-white/40'">
                        <td class="p-3 font-semibold whitespace-nowrap">{{ julat(j) }}</td>
                        <td class="p-3">{{ j.jenis === 'mingguan' ? 'Mingguan' : 'Harian' }}</td>
                        <td class="p-3 font-medium uppercase">{{ j.pegawai }} <span v-if="j.saya" class="normal-case text-xs font-semibold text-purple-700">(anda)</span></td>
                        <td class="p-3">{{ j.kod_bahagian ?? '-' }}</td>
                        <td class="p-3 text-gray-600">{{ j.no_telefon ?? '-' }}</td>
                        <td class="p-3 text-gray-600">{{ j.wakil ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p v-else class="p-6 text-center text-sm text-gray-400">Tiada jadual bertugas di aras ini bagi bulan ini.</p>
    </section>
</template>
