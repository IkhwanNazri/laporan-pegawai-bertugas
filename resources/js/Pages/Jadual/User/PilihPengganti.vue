<script setup>
/**
 * Pegawai bertugas memilih pegawai pengganti sendiri (dari bahagian yang sama).
 * Pengganti & PKA aras dimaklumkan oleh server (JadualUserController@pilihPengganti).
 */
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { useSahkan } from '../../../composables/useSahkan.js'

const props = defineProps({
    jadualId: { type: [String, Number], required: true },
    calon: { type: Array, default: () => [] },
    semasa: { type: String, default: null }, // nama pengganti semasa
    mobile: { type: Boolean, default: false },
})

const buka = ref(false)
const nokp = ref('')
const proses = ref(false)
const { sahkan } = useSahkan()

const hantar = (nilai) => router.patch(`/user/jadual/${props.jadualId}/pengganti`, { pegawai_nokp: nilai }, {
    preserveScroll: true,
    onStart: () => { proses.value = true },
    onFinish: () => { proses.value = false },
    onSuccess: () => { buka.value = false; nokp.value = '' },
})

const simpan = async () => {
    const pegawai = props.calon.find(c => c.nokp === nokp.value)
    if (!pegawai) return
    const ok = await sahkan({
        tajuk: `Pilih ${pegawai.name}?`,
        mesej: `${pegawai.name} akan mengambil alih tugasan dan laporan ini. Dia dan PKA akan dimaklumkan melalui e-mel / peti masuk.`,
        butang: 'Pilih pengganti',
    })
    if (ok) hantar(nokp.value)
}

const batal = async () => {
    const ok = await sahkan({ tajuk: 'Batalkan pengganti?', mesej: `${props.semasa} tidak lagi menjadi pengganti. Anda kembali bertanggungjawab atas tugasan ini.`, butang: 'Batalkan', bahaya: true })
    if (ok) hantar(null)
}
</script>

<template>
    <div :class="mobile ? 'space-y-2' : 'space-y-1.5'">
        <button v-if="!buka" type="button" @click="buka = true"
            :class="mobile
                ? 'w-full rounded-full border border-amber-400 bg-amber-50 py-2.5 text-[13px] font-semibold text-amber-800'
                : 'text-xs font-semibold text-amber-700 hover:underline'">
            {{ semasa ? 'Tukar pengganti' : 'Tidak dapat bertugas? Pilih pengganti' }}
        </button>

        <div v-else :class="mobile ? 'rounded-2xl bg-amber-50 p-3 space-y-2' : 'space-y-1.5 min-w-56'">
            <select v-model="nokp" aria-label="Pegawai pengganti"
                class="w-full rounded-lg border-gray-300 text-sm focus:border-purple-700 focus:ring-purple-700">
                <option value="">-- Pilih pegawai dari bahagian anda --</option>
                <option v-for="c in calon" :key="c.nokp" :value="c.nokp">{{ c.name }}{{ c.jawatan ? ` (${c.jawatan})` : '' }}</option>
            </select>
            <p v-if="!calon.length" class="text-xs text-gray-500">Tiada pegawai layak dalam bahagian anda.</p>
            <p v-if="$page.props.errors.pegawai_nokp" class="text-xs text-red-600">{{ $page.props.errors.pegawai_nokp }}</p>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" :disabled="!nokp || proses" @click="simpan"
                    class="px-3 py-1.5 text-xs font-semibold rounded-full bg-purple-900 text-white hover:bg-purple-800 disabled:opacity-40">Simpan</button>
                <button v-if="semasa" type="button" :disabled="proses" @click="batal"
                    class="px-3 py-1.5 text-xs font-semibold rounded-full text-red-600 hover:bg-red-50">Batalkan pengganti</button>
                <button type="button" @click="buka = false" class="px-2 py-1.5 text-xs text-gray-500 hover:text-gray-800">Tutup</button>
            </div>
        </div>
    </div>
</template>
