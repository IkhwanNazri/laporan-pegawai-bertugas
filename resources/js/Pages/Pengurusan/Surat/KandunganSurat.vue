<script setup>
/**
 * Seksyen Surat Lantikan dalam Pengurusan: senarai templat surat PKA & PPKJ.
 * Juga dipakai oleh halaman PPKJ (/ppkj/templat-surat) dengan `ppkj` = true dan `asas` = laluan PPKJ.
 */
import { reactive, ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { useSahkan } from '../../../composables/useSahkan.js'

const props = defineProps({
    templats: Array,
    tapis: Object,
    bilJenis: Object,
    asas: { type: String, default: '/admin/surat-lantikan' },
    ppkj: { type: Boolean, default: false },
    pkaDilantik: { type: Array, default: null },
})

// Tapisan jenis disimpan dalam URL seksyen Pengurusan
const jenis = ref(props.tapis.jenis)
watch(jenis, (j) => router.get('/pengurusan', { seksyen: 'surat', jenis: j || undefined }, { preserveState: true, preserveScroll: true, replace: true }))

const tab = [
    { kunci: '', label: 'Semua' },
    { kunci: 'pka', label: 'PKA' },
    { kunci: 'ppkj', label: 'PPKJ' },
]
const bil = (k) => (k ? Number(props.bilJenis[k] ?? 0) : Object.values(props.bilJenis).reduce((a, b) => a + Number(b), 0))

const { sahkan } = useSahkan()
const aktifkan = (t) => router.patch(`${props.asas}/${t.id}/aktifkan`, {}, { preserveScroll: true })
const padam = async (t) => {
    const ok = await sahkan({ tajuk: `Padam templat "${t.nama}"?`, mesej: 'Surat lantikan yang telah dijana sebelum ini tidak terjejas.', butang: 'Padam', bahaya: true })
    if (ok) router.delete(`${props.asas}/${t.id}`, { preserveScroll: true })
}

// Admin: isi no. fail rujukan terus dari kad templat
const noRujukan = reactive({})
const simpanNoRujukan = (t) => router.patch(`/admin/surat-lantikan/${t.id}/no-rujukan`, { no_rujukan: noRujukan[t.id] ?? '' }, { preserveScroll: true })
</script>

<template>
    <div class="space-y-6 pb-6">
        <div class="kad-kaca p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p v-if="ppkj" class="text-sm text-gray-600">Sediakan templat surat lantikan PKA bagi bahagian anda.
                        <strong>Nombor fail rujukan</strong> akan diisi oleh Admin. Selepas itu, surat lantikan PKA bahagian anda dijana menggunakan templat <strong>aktif</strong> ini.</p>
                    <p v-else class="text-sm text-gray-600">Templat surat lantikan PKA dan PPKJ. Templat <strong>aktif</strong>
                        digunakan untuk butang <em>Jana dari templat</em> di seksyen Lantikan. Templat yang disediakan PPKJ digunakan bagi PKA bahagian masing-masing.</p>
                </div>
                <Link :href="`${asas}/create${jenis && !ppkj ? `?jenis=${jenis}` : ''}`"
                    class="inline-flex items-center gap-2 h-10 px-5 rounded-full bg-[#5B21B6] text-white text-sm font-semibold shadow hover:bg-[#4C1D95]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Templat baharu
                </Link>
            </div>
            <div v-if="!ppkj" role="tablist" aria-label="Jenis lantikan" class="mt-4 flex flex-wrap gap-2">
                <button v-for="t in tab" :key="t.kunci" type="button" role="tab" :aria-selected="jenis === t.kunci"
                    @click="jenis = t.kunci"
                    :class="['px-4 py-1.5 rounded-full text-xs font-semibold border transition-colors',
                        jenis === t.kunci ? 'bg-[#5B21B6] border-[#5B21B6] text-white' : 'bg-white/70 border-white text-gray-700 hover:bg-white']">
                    {{ t.label }} <span class="opacity-60">({{ bil(t.kunci) }})</span>
                </button>
            </div>
        </div>

        <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
            <article v-for="t in templats" :key="t.id" class="kad-kaca p-5 flex flex-col">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex flex-wrap gap-1.5">
                        <span :class="['px-2.5 py-0.5 rounded-full text-[11px] font-bold', t.jenis === 'pka' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800']">
                            {{ t.jenis.toUpperCase() }}</span>
                        <span v-if="t.bahagian" class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-700">Oleh PPKJ</span>
                    </div>
                    <span v-if="t.aktif" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#5B21B6] text-white text-[11px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>Aktif
                    </span>
                </div>
                <h2 class="mt-3 text-base font-semibold text-gray-900">{{ t.nama }}</h2>
                <p class="mt-1 text-sm text-gray-600 line-clamp-2">{{ t.tajuk }}</p>
                <p v-if="t.bahagian" class="mt-1 text-xs text-gray-500">{{ t.bahagian }}<span v-if="t.dibuat_oleh"> · disediakan oleh {{ t.dibuat_oleh }}</span></p>
                <p class="mt-2 text-xs text-gray-600">No. fail rujukan: <strong>{{ t.no_rujukan || '-' }}</strong></p>

                <!-- Templat PPKJ belum ada no. fail rujukan -->
                <div v-if="t.perlu_no_rujukan" class="mt-3 rounded-xl bg-amber-50 ring-1 ring-amber-200 p-3">
                    <p class="text-xs font-semibold text-amber-800">{{ ppkj ? 'Menunggu Admin mengisi nombor fail rujukan' : 'Perlu nombor fail rujukan' }}</p>
                    <form v-if="!ppkj" @submit.prevent="simpanNoRujukan(t)" class="mt-2 flex gap-2">
                        <input v-model="noRujukan[t.id]" type="text" required placeholder="cth. KPN.BKP.PA.100-1/7/1 (3)"
                            class="min-w-0 flex-1 h-9 rounded-lg border-amber-200 text-xs focus:border-amber-400 focus:ring-amber-400">
                        <button type="submit" class="h-9 px-3 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700">Simpan</button>
                    </form>
                </div>

                <p class="mt-3 text-xs text-gray-500">Dikemas kini {{ t.dikemas_kini }}<span v-if="t.oleh"> oleh {{ t.oleh }}</span></p>
                <div class="mt-auto pt-4 flex flex-wrap items-center gap-2">
                    <Link :href="`${asas}/${t.id}/edit`"
                        class="px-3.5 py-1.5 rounded-full bg-white/80 ring-1 ring-white text-xs font-semibold text-gray-800 hover:bg-white">Edit</Link>
                    <a :href="`${asas}/${t.id}/pratonton`" target="_blank" rel="noopener"
                        class="px-3.5 py-1.5 rounded-full bg-white/80 ring-1 ring-white text-xs font-semibold text-gray-800 hover:bg-white">Preview</a>
                    <button v-if="!t.aktif" type="button" @click="aktifkan(t)"
                        class="px-3.5 py-1.5 rounded-full bg-[#EDE7FF] text-xs font-semibold text-[#5B21B6] hover:bg-[#E0D4FF]">Jadikan aktif</button>
                    <button type="button" @click="padam(t)" class="ml-auto text-xs font-semibold text-red-600 hover:underline">Delete</button>
                </div>
            </article>
            <div v-if="!templats.length" class="kad-kaca md:col-span-2 xl:col-span-3 p-10 text-center text-sm text-gray-500">
                Belum ada templat. Klik <strong>Templat baharu</strong> untuk menyediakan surat lantikan pertama.
            </div>
        </div>

        <!-- PPKJ: senarai PKA yang telah dilantik bagi bahagian (perkara 2c) -->
        <section v-if="pkaDilantik" class="kad-kaca p-5">
            <h3 class="text-base font-bold text-gray-800">PKA dilantik dalam bahagian anda</h3>
            <p class="text-sm text-gray-500">Anda menerima salinan (s.k.) e-mel setiap surat lantikan PKA bahagian ini.</p>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500">
                            <th class="p-2.5">Nama</th>
                            <th class="p-2.5">Aras</th>
                            <th class="p-2.5">Status surat lantikan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="(p, i) in pkaDilantik" :key="i">
                            <td class="p-2.5 font-medium uppercase">{{ p.nama }}</td>
                            <td class="p-2.5">{{ p.aras ?? '-' }}</td>
                            <td class="p-2.5"><span :class="['px-2.5 py-0.5 rounded-full text-xs font-semibold', p.selesai ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800']">{{ p.status }}</span></td>
                        </tr>
                        <tr v-if="!pkaDilantik.length"><td colspan="3" class="p-6 text-center text-gray-400">Belum ada PKA dilantik dalam bahagian anda.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
