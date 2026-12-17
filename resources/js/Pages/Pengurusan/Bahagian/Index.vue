
<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import Pagination from '../../Components/Pagination.vue'
import { useSahkan } from '../../../composables/useSahkan.js'

const props = defineProps({
    bahagians: {
        type: Object,
        default: () => ({ data: [], links: [] })
    },
    tapis: {
        type: Object,
        default: () => ({ cari: '', aras: '' })
    },
    senaraiAras: {
        type: Array,
        default: () => []
    },
    bilAras: {
        type: Object,
        default: () => ({})
    }
})

// ==========================================
// FORM TAMBAH BAHAGIAN
// ==========================================

const form = useForm({
    kod_bahagian: '',
    nama_bahagian: '',
    aras: ''
})

const simpan = () => {
    form.post('/admin/bahagian', {
        preserveScroll: true,
        onSuccess: () => form.reset()
    })
}

// ==========================================
// PADAM BAHAGIAN
// ==========================================

const { sahkan } = useSahkan()

const padam = async (id) => {
    const ok = await sahkan({
        tajuk: 'Padam bahagian ini?',
        mesej: 'Jadual yang berkaitan dengan bahagian ini juga akan terjejas.',
        butang: 'Padam',
        bahaya: true
    })

    if (ok) {
        router.delete(`/admin/bahagian/${id}`, {
            preserveScroll: true
        })
    }
}

// ==========================================
// KEMAS KINI ARAS
// ==========================================

const tetapkanAras = (bahagian, aras) => {
    router.patch(`/admin/bahagian/${bahagian.id}`, {
        aras: aras || null
    }, {
        preserveScroll: true,
        preserveState: true
    })
}

// ==========================================
// CARIAN DAN TAPISAN
// ==========================================

const cari = ref(props.tapis?.cari ?? '')
const tapisAras = ref(props.tapis?.aras ?? '')

let tangguh = null

const muatSemula = () => {
    router.get('/tetapan', {
        seksyen: 'bahagian',
        cari: cari.value || undefined,
        aras: tapisAras.value || undefined
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['bahagians', 'tapis', 'bilAras']
    })
}

watch(cari, () => {
    clearTimeout(tangguh)
    tangguh = setTimeout(muatSemula, 350)
})

watch(tapisAras, () => {
    muatSemula()
})

onBeforeUnmount(() => clearTimeout(tangguh))

// ==========================================
// TAB ARAS
// ==========================================

const bil = (k) => Number(props.bilAras?.[k] ?? 0)

const tabAras = computed(() => [
    {
        kunci: '',
        label: 'Semua',
        bil: Object.values(props.bilAras ?? {})
            .reduce((a, b) => a + Number(b), 0)
    },
    ...props.senaraiAras.map(a => ({
        kunci: String(a),
        label: `Aras ${a}`,
        bil: bil(a)
    })),
    {
        kunci: 'tiada',
        label: 'Belum ditetapkan',
        bil: bil('tiada')
    }
])

const inputClass = `
    w-full rounded-xl border border-white/80
    bg-white/70 px-4 py-3 text-sm text-[#29233F]
    shadow-sm outline-none transition
    placeholder:text-gray-400
    focus:border-purple-400 focus:ring-2 focus:ring-purple-200
`

const kadClass = `
    rounded-2xl bg-white ring-1 ring-[#EEEAF6]
    dark:bg-[#1A1826] dark:ring-white/[.06]
`
</script>

<template>
    <div class="space-y-5 text-[#29233F]">

        <!-- RINGKASAN: satu baris fakta, bukan kad statistik -->
        <dl class="flex flex-wrap items-baseline gap-x-8 gap-y-2 px-1 text-[13px]">
            <div class="flex items-baseline gap-2">
                <dt class="text-[#6B6680] dark:text-[#8F8AA8]">Jumlah bahagian</dt>
                <dd class="text-[16px] font-semibold tabular-nums">{{ tabAras[0].bil }}</dd>
            </div>
            <div class="flex items-baseline gap-2">
                <dt class="text-[#6B6680] dark:text-[#8F8AA8]">Sudah ada aras</dt>
                <dd class="text-[16px] font-semibold tabular-nums">{{ tabAras.slice(1, -1).reduce((a, b) => a + b.bil, 0) }}</dd>
            </div>
            <div class="flex items-baseline gap-2">
                <dt class="text-[#6B6680] dark:text-[#8F8AA8]">Belum ditetapkan</dt>
                <dd :class="['text-[16px] font-semibold tabular-nums', bil('tiada') ? 'text-amber-700 dark:text-amber-400' : '']">{{ bil('tiada') }}</dd>
            </div>
        </dl>

        <!-- KANDUNGAN UTAMA -->
        <div class="grid grid-cols-1 2xl:grid-cols-[minmax(280px,340px)_minmax(0,1fr)] gap-5">

            <!-- BORANG TAMBAH -->
            <section :class="kadClass" class="h-fit p-6">

                <div class="mb-6">
                    <h3 class="text-[16px] font-semibold">
                        Tambah bahagian
                    </h3>
                    <p class="mt-1 text-[13px] text-[#8E89A6]">
                        Daftarkan bahagian baharu ke dalam sistem.
                    </p>
                </div>

                <form @submit.prevent="simpan" class="space-y-5">

                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Kod Bahagian
                        </label>
                        <input
                            v-model="form.kod_bahagian"
                            type="text"
                            placeholder="Contoh: BPM"
                            :class="[inputClass, 'uppercase']"
                            required
                        />
                        <p v-if="form.errors.kod_bahagian" class="mt-1 text-xs text-red-600">
                            {{ form.errors.kod_bahagian }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Nama Penuh Bahagian
                        </label>
                        <input
                            v-model="form.nama_bahagian"
                            type="text"
                            placeholder="Nama bahagian"
                            :class="inputClass"
                            required
                        />
                        <p v-if="form.errors.nama_bahagian" class="mt-1 text-xs text-red-600">
                            {{ form.errors.nama_bahagian }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold">
                            Aras
                        </label>
                        <select v-model="form.aras" :class="inputClass">
                            <option value="">Belum ditetapkan</option>
                            <option v-for="a in senaraiAras" :key="a" :value="a">
                                Aras {{ a }}
                            </option>
                        </select>
                        <p v-if="form.errors.aras" class="mt-1 text-xs text-red-600">
                            {{ form.errors.aras }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="h-11 w-full rounded-full bg-purple-900 px-5 text-sm font-medium text-white transition hover:bg-purple-800 disabled:opacity-50"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Data' }}
                    </button>

                </form>
            </section>

            <!-- SENARAI BAHAGIAN -->
            <div class="min-w-0 space-y-5">

                <!-- CARIAN DAN FILTER -->
                <section :class="kadClass" class="p-5">

                    <div class="mb-4">
                        <h3 class="font-bold text-lg">
                            Senarai Bahagian
                        </h3>
                        <p class="mt-1 text-xs text-gray-500">
                            PKA hanya boleh menyemak bahagian yang berada di aras yang sama dengannya.
                        </p>
                    </div>

                    <div class="relative mb-5">
                        <input
                            v-model="cari"
                            type="search"
                            placeholder="Cari kod atau nama bahagian..."
                            :class="inputClass"
                        />
                    </div>

                    <div class="flex flex-wrap gap-2" role="tablist">
                        <button
                            v-for="t in tabAras"
                            :key="t.kunci"
                            type="button"
                            role="tab"
                            :aria-selected="String(tapisAras) === t.kunci"
                            @click="tapisAras = t.kunci"
                            :class="[
                                'rounded-xl border px-3.5 py-2.5 text-xs font-semibold transition',
                                String(tapisAras) === t.kunci
                                    ? 'border-purple-800 bg-purple-800 text-white shadow-md shadow-purple-900/20'
                                    : t.kunci === 'tiada' && t.bil > 0
                                        ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100'
                                        : 'border-white bg-white/70 text-gray-600 hover:border-purple-300 hover:text-purple-700'
                            ]"
                        >
                            {{ t.label }}
                            <span class="ml-1 opacity-70">({{ t.bil }})</span>
                        </button>
                    </div>

                </section>

                <!-- JADUAL -->
                <section :class="kadClass" class="overflow-hidden">

                    <div class="flex items-center justify-between border-b border-purple-100/70 px-5 py-4">
                        <div>
                            <h3 class="font-bold">Rekod Bahagian</h3>
                            <p class="mt-1 text-xs text-gray-400">
                                Pengurusan maklumat dan aras bahagian
                            </p>
                        </div>
                        <span class="rounded-lg bg-purple-100 px-3 py-1.5 text-xs font-bold text-purple-800">
                            {{ bahagians.total ?? bahagians.data?.length ?? 0 }} Rekod
                        </span>
                    </div>

                    <div class="overflow-x-auto tanpa-skrol">
                        <table class="w-full table-auto text-left">

                            <thead>
                                <tr class="border-b border-purple-100/70 bg-white/30 text-[11px] uppercase tracking-wider text-gray-400">
                                    <th class="px-4 py-3.5">Kod</th>
                                    <th class="px-4 py-3.5">Nama Bahagian</th>
                                    <th class="px-4 py-3.5">Aras</th>
                                    <th class="px-4 py-3.5 text-right">Tindakan</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-purple-100/50">

                                <tr
                                    v-for="b in bahagians.data"
                                    :key="b.id"
                                    class="transition hover:bg-purple-50/40"
                                >
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <span class="font-bold text-purple-800">
                                            {{ b.kod_bahagian }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-4">
                                        <span class="text-sm font-medium text-gray-700">
                                            {{ b.nama_bahagian }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-4">
                                        <select
                                            :value="b.aras ?? ''"
                                            @change="tetapkanAras(b, $event.target.value)"
                                            :aria-label="`Aras ${b.kod_bahagian}`"
                                            :class="[
                                                'max-w-[160px] cursor-pointer rounded-xl border-0 px-3 py-2 text-xs font-semibold focus:ring-2 focus:ring-purple-400',
                                                b.aras
                                                    ? 'bg-purple-100 text-purple-800'
                                                    : 'bg-amber-100 text-amber-800'
                                            ]"
                                        >
                                            <option value="">Belum ditetapkan</option>
                                            <option v-for="a in senaraiAras" :key="a" :value="a">
                                                Aras {{ a }}
                                            </option>
                                        </select>
                                    </td>

                                    <td class="px-4 py-4 text-right">
                                        <button
                                            type="button"
                                            @click="padam(b.id)"
                                            class="whitespace-nowrap rounded-lg px-2.5 py-2 text-xs font-semibold text-red-500 transition hover:bg-red-50 hover:text-red-700"
                                        >
                                            Padam
                                        </button>
                                    </td>
                                </tr>

                                <tr v-if="!bahagians.data?.length">
                                    <td colspan="4" class="px-5 py-16 text-center">
                                        <div class="mx-auto flex max-w-xs flex-col items-center">
                                            <p class="text-sm font-semibold text-gray-600">
                                                Tiada rekod bahagian ditemui
                                            </p>
                                            <p class="mt-1 text-xs text-gray-400">
                                                Cuba ubah carian atau penapis aras.
                                            </p>
                                        </div>
                                    </td>
                                </tr>

                            </tbody>
                        </table>
                    </div>

                    <div v-if="bahagians.links?.length" class="border-t border-purple-100/70 px-5 py-4">
                        <Pagination :links="bahagians.links" />
                    </div>

                </section>
            </div>
        </div>
    </div>
</template>
