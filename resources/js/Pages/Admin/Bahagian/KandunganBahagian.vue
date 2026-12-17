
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
    },
    // Ke mana tapisan dihantar (Pengurusan secara lalai)
    laluan: {
        type: String,
        default: '/pengurusan'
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
    router.get(props.laluan, {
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

// ==========================================
// PRATONTON PENTAS (bar ikut bilangan bahagian setiap aras)
// ==========================================

const pratonton = computed(() => {
    const senarai = props.senaraiAras.map(a => ({ label: `Aras ${a}`, bil: bil(a) }))
    const maks = Math.max(1, ...senarai.map(s => s.bil))

    return senarai.map(s => ({ ...s, tinggi: Math.max(12, Math.round((s.bil / maks) * 100)) }))
})

const inputClass = `
    w-full rounded-xl border border-white/80
    bg-white/70 px-4 py-3 text-sm text-[#29233F]
    shadow-sm outline-none transition
    placeholder:text-gray-400
    focus:border-purple-400 focus:ring-2 focus:ring-purple-200
`
</script>

<template>
    <div class="space-y-6 text-[#29233F]">

        <!-- RINGKASAN: satu baris fakta -->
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
        <div class="grid grid-cols-1 gap-6 2xl:grid-cols-[minmax(280px,340px)_minmax(0,1fr)]">

            <!-- KAD TAMBAH BAHAGIAN -->
            <section class="kad kad-ungu masuk h-fit" style="--tunda: 60ms">
                <div class="pentas pentas-ungu">
                    <span class="helai-belakang helai-1 bg-[#C4B5FD]"></span>
                    <span class="helai-belakang helai-2 bg-[#DDD6FE]"></span>

                    <div class="helai-depan grid place-items-center">
                        <span class="grid size-12 place-items-center rounded-2xl bg-[#EDE6FC] text-[#7A3FD1]">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                        </span>
                    </div>
                </div>

                <div class="isi">
                    <p class="label"><span class="titik"></span>Borang baharu</p>
                    <h2 class="tajuk">Tambah bahagian</h2>
                    <p class="huraian">Daftarkan bahagian baharu ke dalam sistem.</p>

                    <form @submit.prevent="simpan" class="mt-5 space-y-4">
                        <div>
                            <label class="mb-2 block text-sm font-semibold">Kod Bahagian</label>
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
                            <label class="mb-2 block text-sm font-semibold">Nama Penuh Bahagian</label>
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
                            <label class="mb-2 block text-sm font-semibold">Aras</label>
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
                </div>
            </section>

            <!-- KAD SENARAI BAHAGIAN -->
            <div class="min-w-0 space-y-6">
                <section class="kad kad-oren masuk" style="--tunda: 120ms">
                    <div class="pentas pentas-oren">
                        <span class="helai-belakang helai-1 bg-[#FDBA74]"></span>
                        <span class="helai-belakang helai-2 bg-[#FED7AA]"></span>

                        <div class="helai-depan">
                            <div class="flex h-[92px] items-end gap-3">
                                <div v-for="p in pratonton" :key="p.label" class="flex flex-1 flex-col items-center gap-1.5">
                                    <span
                                        class="w-full rounded-md bg-[#FF7A1A]"
                                        :style="{ height: `${p.tinggi}%` }"
                                    ></span>
                                    <span class="text-[9px] font-semibold text-[#9A95A3]">{{ p.label.replace('Aras ', 'A') }}</span>
                                </div>
                                <p v-if="!pratonton.length" class="w-full text-center text-[11px] text-[#9A95A3]">
                                    Tiada aras ditetapkan
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="isi">
                        <p class="label"><span class="titik"></span>Rekod</p>
                        <h2 class="tajuk">Senarai bahagian</h2>
                        <p class="huraian">PKA hanya boleh menyemak bahagian yang berada di aras yang sama dengannya.</p>

                        <!-- CARIAN DAN TAPISAN -->
                        <div class="mt-5 space-y-4">
                            <input
                                v-model="cari"
                                type="search"
                                placeholder="Cari kod atau nama bahagian..."
                                :class="inputClass"
                            />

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
                        </div>

                        <!-- JADUAL -->
                        <div class="mt-5 overflow-hidden rounded-[22px] bg-white ring-1 ring-[#EEEAF6] dark:bg-[#15131F] dark:ring-white/[.06]">
                            <div class="flex items-center justify-between border-b border-purple-100/70 px-5 py-4 dark:border-white/[.06]">
                                <div>
                                    <h3 class="font-bold">Rekod Bahagian</h3>
                                    <p class="mt-1 text-xs text-gray-400">Pengurusan maklumat dan aras bahagian</p>
                                </div>
                                <span class="rounded-lg bg-purple-100 px-3 py-1.5 text-xs font-bold text-purple-800">
                                    {{ bahagians.total ?? bahagians.data?.length ?? 0 }} Rekod
                                </span>
                            </div>

                            <div class="overflow-x-auto tanpa-skrol">
                                <table class="w-full table-auto text-left">
                                    <thead>
                                        <tr class="border-b border-purple-100/70 bg-white/30 text-[11px] uppercase tracking-wider text-gray-400 dark:border-white/[.06]">
                                            <th class="px-4 py-3.5">Kod</th>
                                            <th class="px-4 py-3.5">Nama Bahagian</th>
                                            <th class="px-4 py-3.5">Aras</th>
                                            <th class="px-4 py-3.5 text-right">Tindakan</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-purple-100/50 dark:divide-white/[.06]">
                                        <tr
                                            v-for="b in bahagians.data"
                                            :key="b.id"
                                            class="transition hover:bg-purple-50/40 dark:hover:bg-white/[.03]"
                                        >
                                            <td class="whitespace-nowrap px-4 py-4">
                                                <span class="font-bold text-purple-800 dark:text-[#B48CFF]">{{ b.kod_bahagian }}</span>
                                            </td>

                                            <td class="px-4 py-4">
                                                <span class="text-sm font-medium text-gray-700 dark:text-[#D6D2E6]">{{ b.nama_bahagian }}</span>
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
                                                    <p class="text-sm font-semibold text-gray-600 dark:text-[#D6D2E6]">Tiada rekod bahagian ditemui</p>
                                                    <p class="mt-1 text-xs text-gray-400">Cuba ubah carian atau penapis aras.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-if="bahagians.links?.length" class="border-t border-purple-100/70 px-5 py-4 dark:border-white/[.06]">
                                <Pagination :links="bahagians.links" />
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* ---- Kad: sama bentuk dengan Pilihan.vue (30px / squircle 56px) ---- */
.kad {
    display: flex;
    flex-direction: column;
    padding: 8px;
    border-radius: 30px;
    background: rgba(255, 255, 255, .82);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .85), 0 12px 30px -22px rgba(60, 35, 130, .4);
    transition: box-shadow 240ms ease;
}

.kad-ungu {
    --aksen: #7A3FD1;
}

.kad-oren {
    --aksen: #EA580C;
}

.kad:hover {
    box-shadow: inset 0 0 0 1px #fff, 0 24px 44px -26px rgba(60, 35, 130, .5);
}

/* ---- Pentas pratonton: jejari sepusat (30 - 8 = 22) ---- */
.pentas {
    position: relative;
    overflow: hidden;
    height: 160px;
    display: grid;
    place-items: center;
    border-radius: 22px;
    isolation: isolate;
}

.pentas-ungu {
    background:
        radial-gradient(120% 90% at 100% 0%, rgba(255, 255, 255, .7) 0%, rgba(255, 255, 255, 0) 55%),
        #EDE6FC;
}

.pentas-oren {
    background:
        radial-gradient(120% 90% at 0% 0%, rgba(255, 255, 255, .7) 0%, rgba(255, 255, 255, 0) 55%),
        #FFEEDF;
}

.pentas::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: -1;
    background-image: radial-gradient(rgba(28, 26, 34, .08) 1px, transparent 1px);
    background-size: 14px 14px;
    mask-image: linear-gradient(180deg, #000 0%, transparent 85%);
}

/* ---- Helaian bertindan ---- */
.helai-depan,
.helai-belakang {
    grid-area: 1 / 1;
    width: 228px;
    border-radius: 16px;
    transition: transform 380ms cubic-bezier(.2, 0, 0, 1);
}

.helai-depan {
    position: relative;
    z-index: 2;
    padding: 14px;
    background: #fff;
    box-shadow:
        0 0 0 1px rgba(28, 26, 34, .05),
        0 1px 2px rgba(28, 26, 34, .06),
        0 14px 28px -14px rgba(28, 26, 34, .28);
}

.helai-belakang {
    height: 110px;
    box-shadow: 0 0 0 1px rgba(28, 26, 34, .04);
}

.helai-1 {
    z-index: 1;
    transform: translateY(10px) scale(.94);
}

.helai-2 {
    z-index: 0;
    transform: translateY(19px) scale(.88);
}

.kad:hover .helai-depan {
    transform: translateY(-6px);
}

.kad:hover .helai-1 {
    transform: translate(-22px, 6px) rotate(-6deg) scale(.96);
}

.kad:hover .helai-2 {
    transform: translate(24px, 10px) rotate(7deg) scale(.92);
}

/* ---- Teks ---- */
.isi {
    padding: 18px 16px 14px;
}

.label {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 500;
    color: var(--aksen);
}

.titik {
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: var(--aksen);
}

.tajuk {
    margin-top: 6px;
    font-size: 20px;
    font-weight: 600;
    line-height: 1.2;
    letter-spacing: -0.02em;
    color: #1C1A22;
}

.huraian {
    margin-top: 6px;
    font-size: 14px;
    line-height: 1.55;
    color: #6B6675;
    text-wrap: pretty;
}

/* ---- Masuk: naik & pudar, berperingkat ---- */
.masuk {
    animation: masuk 460ms cubic-bezier(.2, 0, 0, 1) both;
    animation-delay: var(--tunda, 0ms);
}

@keyframes masuk {
    from {
        opacity: 0;
        transform: translateY(10px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

@supports (corner-shape: squircle) {
    .kad {
        border-radius: 56px;
        corner-shape: squircle;
    }

    .pentas {
        border-radius: 44px;
        corner-shape: squircle;
    }

    .helai-depan,
    .helai-belakang {
        border-radius: 26px;
        corner-shape: squircle;
    }
}

/* ---- Mod gelap ---- */
.dark .kad {
    background: #1A1826;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .06);
}

.dark .kad:hover {
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .1), 0 18px 36px -22px rgba(0, 0, 0, .85);
}

.dark .pentas-ungu {
    background: radial-gradient(120% 90% at 100% 0%, rgba(180, 140, 255, .14) 0%, transparent 55%), #221D35;
}

.dark .pentas-oren {
    background: radial-gradient(120% 90% at 0% 0%, rgba(255, 140, 60, .14) 0%, transparent 55%), #2A1F1A;
}

.dark .pentas::before {
    background-image: radial-gradient(rgba(255, 255, 255, .06) 1px, transparent 1px);
}

.dark .helai-belakang {
    opacity: .35;
}

.dark .tajuk {
    color: #EEEBFA;
}

.dark .huraian {
    color: #A9A4C0;
}

.dark .kad-ungu {
    --aksen: #B48CFF;
}

.dark .kad-oren {
    --aksen: #FB923C;
}

@media (prefers-reduced-motion: reduce) {
    .masuk {
        animation: none;
    }

    .helai-depan,
    .helai-belakang {
        transition: none;
    }

    .kad:hover .helai-depan {
        transform: none;
    }

    .kad:hover .helai-1 {
        transform: translateY(10px) scale(.94);
    }

    .kad:hover .helai-2 {
        transform: translateY(19px) scale(.88);
    }
}
</style>
