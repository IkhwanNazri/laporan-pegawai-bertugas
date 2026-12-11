<script setup>
import { ref, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import { useSahkan } from '../../../composables/useSahkan.js'

const props = defineProps({ templats: Array, tapis: Object, bilJenis: Object })

const jenis = ref(props.tapis.jenis)
watch(jenis, (j) => router.get('/admin/surat-lantikan', { jenis: j || undefined }, { preserveState: true, preserveScroll: true, replace: true }))
const tab = [
    { kunci: '', label: 'Semua' },
    { kunci: 'pka', label: 'PKA' },
    { kunci: 'ppkj', label: 'PPKJ' },
]
const bil = (k) => (k ? Number(props.bilJenis[k] ?? 0) : Object.values(props.bilJenis).reduce((a, b) => a + Number(b), 0))

const { sahkan } = useSahkan()
const aktifkan = (t) => router.patch(`/admin/surat-lantikan/${t.id}/aktifkan`, {}, { preserveScroll: true })
const padam = async (t) => {
    const ok = await sahkan({ tajuk: `Padam templat "${t.nama}"?`, mesej: 'Surat lantikan yang telah dijana sebelum ini tidak terjejas.', butang: 'Padam', bahaya: true })
    if (ok) router.delete(`/admin/surat-lantikan/${t.id}`, { preserveScroll: true })
}
</script>

<template>
    <AppLayout title="Surat Lantikan">
        <div class="kad-kaca p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-gray-600">Templat surat lantikan PKA dan PPKJ. Templat <strong>aktif</strong>
                        digunakan untuk butang <em>Jana dari templat</em> di halaman Lantikan.</p>
                </div>
                <Link :href="`/admin/surat-lantikan/create${jenis ? `?jenis=${jenis}` : ''}`"
                    class="inline-flex items-center gap-2 h-10 px-5 rounded-full bg-[#5B21B6] text-white text-sm font-semibold shadow hover:bg-[#4C1D95]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Templat baharu
                </Link>
            </div>
            <div role="tablist" aria-label="Jenis lantikan" class="mt-4 flex flex-wrap gap-2">
                <button v-for="t in tab" :key="t.kunci" type="button" role="tab" :aria-selected="jenis === t.kunci"
                    @click="jenis = t.kunci"
                    :class="['px-4 py-1.5 rounded-full text-xs font-semibold border transition-colors',
                        jenis === t.kunci ? 'bg-[#5B21B6] border-[#5B21B6] text-white' : 'bg-white/70 border-white text-gray-700 hover:bg-white']">
                    {{ t.label }} <span class="opacity-60">({{ bil(t.kunci) }})</span>
                </button>
            </div>
        </div>

        <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4 pb-6">
            <article v-for="t in templats" :key="t.id" class="kad-kaca p-5 flex flex-col">
                <div class="flex items-start justify-between gap-3">
                    <span
                        :class="['px-2.5 py-0.5 rounded-full text-[11px] font-bold', t.jenis === 'pka' ? 'bg-blue-100 text-blue-800' : 'bg-green-100 text-green-800']">{{
                            t.jenis.toUpperCase() }}</span>
                    <span v-if="t.aktif"
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#5B21B6] text-white text-[11px] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>Aktif
                    </span>
                </div>
                <h2 class="mt-3 text-base font-semibold text-gray-900">{{ t.nama }}</h2>
                <p class="mt-1 text-sm text-gray-600 line-clamp-2">{{ t.tajuk }}</p>
                <p class="mt-3 text-xs text-gray-500">Dikemas kini {{ t.dikemas_kini }}<span v-if="t.oleh"> oleh {{
                    t.oleh }}</span></p>
                <div class="mt-auto pt-4 flex flex-wrap items-center gap-2">
                    <Link :href="`/admin/surat-lantikan/${t.id}/edit`"
                        class="px-3.5 py-1.5 rounded-full bg-white/80 ring-1 ring-white text-xs font-semibold text-gray-800 hover:bg-white">
                        Edit</Link>
                    <a :href="`/admin/surat-lantikan/${t.id}/pratonton`" target="_blank" rel="noopener"
                        class="px-3.5 py-1.5 rounded-full bg-white/80 ring-1 ring-white text-xs font-semibold text-gray-800 hover:bg-white">Preview</a>
                    <button v-if="!t.aktif" type="button" @click="aktifkan(t)"
                        class="px-3.5 py-1.5 rounded-full bg-[#EDE7FF] text-xs font-semibold text-[#5B21B6] hover:bg-[#E0D4FF]">Jadikan
                        aktif</button>
                    <button type="button" @click="padam(t)"
                        class="ml-auto text-xs font-semibold text-red-600 hover:underline">Delete</button>
                </div>
            </article>
            <div v-if="!templats.length"
                class="kad-kaca md:col-span-2 xl:col-span-3 p-10 text-center text-sm text-gray-500">
                Belum ada templat. Klik <strong>Templat baharu</strong> untuk menyediakan surat lantikan pertama.
            </div>
        </div>
    </AppLayout>
</template>
