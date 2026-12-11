<script setup>
import { ref, computed, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import Pagination from '../../Components/Pagination.vue'
import { useSahkan } from '../../../composables/useSahkan.js'

const props = defineProps({ bahagians: Object, tapis: Object, senaraiAras: Array, bilAras: Object })

const form = useForm({ kod_bahagian: '', nama_bahagian: '', aras: '' })
const simpan = () => form.post('/admin/bahagian', { preserveScroll: true, onSuccess: () => form.reset() })

const { sahkan } = useSahkan()
const padam = async (id) => {
    const ok = await sahkan({ tajuk: 'Padam bahagian ini?', mesej: 'Jadual yang berkaitan dengan bahagian ini juga akan terjejas.', butang: 'Padam', bahaya: true })
    if (ok) router.delete(`/admin/bahagian/${id}`, { preserveScroll: true })
}

// PKA aras itu hanya nampak bahagian yang berada di aras yang sama
const tetapkanAras = (b, aras) => router.patch(`/admin/bahagian/${b.id}`, { aras }, { preserveScroll: true, preserveState: true })

// ---- Tapis (disimpan dalam URL) ----
const cari = ref(props.tapis.cari)
const tapisAras = ref(props.tapis.aras)
const muatSemula = () => router.get('/admin/bahagian',
    { cari: cari.value || undefined, aras: tapisAras.value || undefined },
    { preserveState: true, preserveScroll: true, replace: true })
let tangguh
watch(cari, () => { clearTimeout(tangguh); tangguh = setTimeout(muatSemula, 350) })
watch(tapisAras, muatSemula)

const bil = (k) => Number(props.bilAras[k] ?? 0)
const tabAras = computed(() => [
    { kunci: '', label: 'Semua', bil: Object.values(props.bilAras).reduce((a, b) => a + Number(b), 0) },
    ...props.senaraiAras.map(a => ({ kunci: a, label: `Aras ${a}`, bil: bil(a) })),
    { kunci: 'tiada', label: 'Belum ditetapkan', bil: bil('tiada') },
])

const input = 'mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500'
</script>

<template>
    <AppLayout title="Pengurusan Bahagian">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="kad-kaca p-6 h-fit">
                <h3 class="font-bold text-gray-800 mb-4">Tambah Bahagian Baru</h3>
                <form @submit.prevent="simpan" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Kod Bahagian (Cth: BPM)</label>
                        <input v-model="form.kod_bahagian" type="text" :class="[input, 'uppercase']" required>
                        <p v-if="form.errors.kod_bahagian" class="text-xs text-red-600 mt-1">{{ form.errors.kod_bahagian }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nama Penuh Bahagian</label>
                        <input v-model="form.nama_bahagian" type="text" :class="input" required>
                        <p v-if="form.errors.nama_bahagian" class="text-xs text-red-600 mt-1">{{ form.errors.nama_bahagian }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Aras</label>
                        <select v-model="form.aras" :class="input">
                            <option value="">-- Belum ditetapkan --</option>
                            <option v-for="a in senaraiAras" :key="a" :value="a">Aras {{ a }}</option>
                        </select>
                        <p v-if="form.errors.aras" class="text-xs text-red-600 mt-1">{{ form.errors.aras }}</p>
                    </div>
                    <button type="submit" :disabled="form.processing" class="w-full py-2 bg-purple-900 text-white rounded-lg text-sm font-medium hover:bg-purple-800 disabled:opacity-50">
                        Simpan Data
                    </button>
                </form>
            </div>

            <div class="md:col-span-2 space-y-4 min-w-0">
                <!-- Tapis aras -->
                <div class="kad-kaca p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-gray-500">PKA hanya boleh menyemak bahagian yang berada di aras yang sama dengannya.</p>
                        <input v-model="cari" type="search" placeholder="Cari kod atau nama bahagian..."
                            class="w-full sm:w-64 rounded-xl border-gray-200 text-sm focus:border-purple-700 focus:ring-purple-700">
                    </div>
                    <div role="tablist" aria-label="Tapis aras" class="flex flex-wrap gap-2">
                        <button v-for="t in tabAras" :key="t.kunci" type="button" role="tab" :aria-selected="tapisAras === t.kunci"
                            @click="tapisAras = t.kunci"
                            :class="['px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors',
                                tapisAras === t.kunci
                                    ? 'bg-purple-900 border-purple-900 text-white shadow'
                                    : t.kunci === 'tiada' && t.bil
                                        ? 'bg-amber-50 border-amber-300 text-amber-800 hover:bg-amber-100'
                                        : 'bg-white border-gray-200 text-gray-700 hover:border-purple-300 hover:bg-purple-50']">
                            {{ t.label }} <span class="opacity-60">({{ t.bil }})</span>
                        </button>
                    </div>
                </div>

                <div class="kad-kaca p-6 overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 text-sm text-gray-500 uppercase bg-white/40">
                                <th class="p-3">Kod</th>
                                <th class="p-3">Nama Bahagian</th>
                                <th class="p-3">Aras</th>
                                <th class="p-3 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm">
                            <tr v-for="b in bahagians.data" :key="b.id" class="hover:bg-white/40">
                                <td class="p-3 font-semibold text-purple-900">{{ b.kod_bahagian }}</td>
                                <td class="p-3 text-gray-700">{{ b.nama_bahagian }}</td>
                                <td class="p-3">
                                    <select :value="b.aras ?? ''" @change="tetapkanAras(b, $event.target.value)"
                                        :aria-label="`Aras ${b.kod_bahagian}`"
                                        :class="['py-1 pl-2 pr-7 text-xs rounded-full font-semibold border-0 focus:ring-2 focus:ring-purple-700',
                                            b.aras ? 'bg-purple-100 text-purple-800' : 'bg-amber-100 text-amber-800']">
                                        <option value="">Belum ditetapkan</option>
                                        <option v-for="a in senaraiAras" :key="a" :value="a">Aras {{ a }}</option>
                                    </select>
                                </td>
                                <td class="p-3 text-right">
                                    <button @click="padam(b.id)" class="text-red-600 hover:text-red-900 font-medium text-xs">Padam</button>
                                </td>
                            </tr>
                            <tr v-if="!bahagians.data.length">
                                <td colspan="4" class="p-4 text-center text-gray-400">Tiada rekod bahagian ditemui.</td>
                            </tr>
                        </tbody>
                    </table>
                    <Pagination :links="bahagians.links" />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
