<script setup>
/**
 * Tetapan (PKA & Admin): Profil, Papan pemuka (kad tersuai), Peringatan automatik (PKA sahaja).
 * Seksyen dipilih melalui ?seksyen=profil|papan|peringatan.
 * Kad yang dicipta terus muncul di papan pemuka; susun & arkib dibuat di papan pemuka.
 */
import { computed, ref } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '../../Layouts/AppLayout.vue'
import KadTersuai from './KadTersuai.vue'
import SeksyenPeringatan from './SeksyenPeringatan.vue'
import KandunganProfil from '../Profile/KandunganProfil.vue'
import KandunganPengguna from './KandunganPengguna.vue'
import IkonHias from '../Dashboard/Papan/IkonHias.vue'
import { IKON_KAD, WARNA_KAD } from './kadTersuai.js'
import KandunganBahagian from '../Admin/Bahagian/KandunganBahagian.vue'
import { useSahkan } from '../../composables/useSahkan.js'
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome'
import { faPenToSquare, faTrashCan, faPlus, faBoxArchive,faBuilding ,faTableCellsLarge, faUser, faUsers, faBell } from '@fortawesome/free-solid-svg-icons'

const props = defineProps({
    seksyen: { type: String, default: 'profil', },
    user: { type: Object, required: true },
    bahagians: { type: Object, required: true },
    kad: { type: Array, default: () => [] },
    pilihan: { type: Object, required: true },
    peringatan: { type: Object, default: null }, // null = bukan PKA
    tapis: { type: Object, default: () => ({ cari: '', aras: '' }) },
senaraiAras: { type: Array, default: () => [] },
bilAras: { type: Object, default: () => ({}) },
pengguna: { type: Object, default: () => ({ data: [], links: [] }) },
tapisPengguna: { type: Object, default: () => ({ cari: '', peranan: '', susun: 'terbaru' }) },
bilPeranan: { type: Object, default: () => ({}) },
urusAdmin: { type: Boolean, default: false }, // Bahagian & Pengguna: Admin sahaja
})

const SEKSYEN = computed(() => [
    { kunci: 'profil', label: 'Profil', ikon: faUser, teks: 'Maklumat akaun dan kata laluan anda.' },
    { kunci: 'papan', label: 'Papan pemuka', ikon: faTableCellsLarge, teks: 'Urus kad tersuai yang dipaparkan di papan pemuka anda.' },
    ...(props.urusAdmin ? [
        // { kunci: 'bahagian', label: 'Bahagian', ikon: faBuilding, teks: 'Maklumat bahagian dan aras pejabat.' },
        // { kunci: 'pengguna', label: 'Pengguna', ikon: faUsers, teks: 'Urus akaun dan maklumat pengguna sistem.' },
    ] : []),
    ...(props.peringatan ? [{ kunci: 'peringatan', label: 'Peringatan automatik', ikon: faBell, teks: 'E-mel jadual kepada pegawai bertugas secara automatik.' }] : []),
])
const semasa = computed(() => SEKSYEN.value.find(s => s.kunci === props.seksyen) ?? SEKSYEN.value[0])

const { sahkan } = useSahkan()

const kosong = { tajuk: '', teks: '', ikon: 'nota', warna: 'ungu', pautan: '' }
const borang = useForm({ ...kosong })
const diedit = ref(null) // id kad yang sedang diedit (null = cipta baharu)

const mulaEdit = (k) => {
    diedit.value = k.id
    Object.assign(borang, { tajuk: k.tajuk, teks: k.teks ?? '', ikon: k.ikon, warna: k.warna, pautan: k.pautan ?? '' })
    borang.clearErrors()
    window.scrollTo({ top: 0, behavior: 'smooth' })
}
const batal = () => { diedit.value = null; Object.assign(borang, kosong); borang.clearErrors() }

const simpan = () => {
    const pilihan = { preserveScroll: true, onSuccess: batal }
    diedit.value ? borang.patch(`/tetapan/kad/${diedit.value}`, pilihan) : borang.post('/tetapan/kad', pilihan)
}

const padam = async (k) => {
    if (await sahkan({ tajuk: `Padam kad "${k.tajuk}"?`, mesej: 'Kad akan dibuang dari papan pemuka anda.', butang: 'Padam', bahaya: true })) {
        router.delete(`/tetapan/kad/${k.id}`, { preserveScroll: true, onSuccess: () => { if (diedit.value === k.id) batal() } })
    }
}

const bilAktif = computed(() => props.kad.filter(k => !k.diarkib).length)
</script>

<template>
    <AppLayout title="Tetapan">
        <div class="mx-auto w-full max-w-6xl text-[#1E1B3A] dark:text-[#EEEBFA]">
            <header class="px-1">
                <h1 class="text-[30px] font-semibold tracking-[-0.02em]">Tetapan</h1>
                <p class="mt-1 text-[14px] text-[#6B6680] dark:text-[#8F8AA8]">{{ semasa.teks }}</p>
            </header>

            <div class="mt-7 grid gap-8 lg:grid-cols-[188px_minmax(0,1fr)]">
                <!-- Indeks seksyen: lajur tegak di desktop, leret mendatar di mobile -->
                <nav class="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1 lg:sticky lg:top-6 lg:mx-0 lg:flex-col lg:self-start lg:overflow-visible lg:px-0 tanpa-skrol"
                    aria-label="Seksyen tetapan">
                    <Link v-for="s in SEKSYEN" :key="s.kunci" :href="`/tetapan?seksyen=${s.kunci}`" preserve-scroll
                        :aria-current="semasa.kunci === s.kunci ? 'page' : undefined"
                        :class="['group relative flex shrink-0 items-center justify-center gap-3 overflow-hidden rounded-full px-3 h-10 text-[14px] transition-colors duration-300',
                            semasa.kunci === s.kunci
                                ? 'butang-kilat'
                                : 'text-black hover:text-white dark:text-[#8F8AA8] dark:hover:text-white']">
                        <!-- Isian hover meluncur (sama seperti sidebar); tiada pada tab aktif -->
                        <span v-if="semasa.kunci !== s.kunci" class="isian-tab" aria-hidden="true"></span>
                        <FontAwesomeIcon :icon="s.ikon"
                            :class="['relative z-10 w-4 text-[13px] transition-colors', semasa.kunci === s.kunci ? 'text-white' : 'text-black group-hover:text-white dark:text-[#A59FBB]']" />
                        <span class="relative z-10">{{ s.label }}</span>
                    </Link>
                </nav>

                <div class="min-w-0">

        <KandunganProfil
    v-if="semasa.kunci === 'profil'"
    :user="user"
    class="mt-5"
/>

<!-- Pengurusan Bahagian -->
<!-- <KandunganBahagian
    v-else-if="semasa.kunci === 'bahagian'"
    :bahagians="bahagians"
    :tapis="tapis"
    :senarai-aras="senaraiAras"
    :bil-aras="bilAras"
    class="mt-5"
/>
<KandunganPengguna
    v-else-if="semasa.kunci === 'pengguna'"
    :users="pengguna"
    :tapis="tapisPengguna"
    :bil-peranan="bilPeranan"
    laluan="/tetapan"
    :parameter="{ seksyen: 'pengguna' }"
    class="mt-5"
/> -->

<!-- Peringatan -->
<SeksyenPeringatan
    v-else-if="semasa.kunci === 'peringatan'"
    class="mt-5"
    :tetapan="peringatan.tetapan"
    :akan-datang="peringatan.akanDatang"
/>


            <!-- Papan pemuka: kad tersuai -->
            <template v-else-if="semasa.kunci === 'papan'">
                <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <!-- Borang -->
                    <form @submit.prevent="simpan" class="kad-kaca p-6">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-[17px] font-semibold">{{ diedit ? 'Edit kad' : 'Kad baharu' }}</h2>
                            <button v-if="diedit" type="button" @click="batal"
                                class="text-[13px] font-medium text-[#4B2E91] hover:underline">Batal edit</button>
                        </div>

                        <label class="block mt-5 text-[13px] font-medium text-gray-700">Tajuk
                            <input v-model="borang.tajuk" type="text" maxlength="80" required
                                placeholder="cth. Mesyuarat PKA bulanan" class="kawalan-elok mt-1" />
                        </label>
                        <p v-if="borang.errors.tajuk" class="mt-1 text-xs text-red-600">{{ borang.errors.tajuk }}</p>

                        <label class="block mt-4 text-[13px] font-medium text-gray-700">Teks <span
                                class="font-normal text-gray-400">(pilihan)</span>
                            <textarea v-model="borang.teks" rows="3" maxlength="300"
                                placeholder="Nota ringkas yang dipaparkan dalam kad"
                                class="mt-1 w-full rounded-[14px] border-[#E4DEF5] text-sm focus:border-purple-600 focus:ring-purple-600"></textarea>
                        </label>
                        <p class="text-right text-[11px] text-gray-400 tabular-nums">{{ borang.teks.length }}/300</p>

                        <label class="block mt-2 text-[13px] font-medium text-gray-700">Pautan <span
                                class="font-normal text-gray-400">(pilihan)</span>
                            <input v-model="borang.pautan" type="text" maxlength="255"
                                placeholder="/pka/laporan atau https://…" class="kawalan-elok mt-1" />
                        </label>
                        <p v-if="borang.errors.pautan" class="mt-1 text-xs text-red-600">{{ borang.errors.pautan }}</p>

                        <fieldset class="mt-5">
                            <legend class="text-[13px] font-medium text-gray-700">Ikon</legend>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <label v-for="kunci in pilihan.ikon" :key="kunci"
                                    :class="['cursor-pointer rounded-2xl p-1 ring-2 transition', borang.ikon === kunci ? 'ring-purple-600' : 'ring-transparent hover:ring-purple-200']">
                                    <input v-model="borang.ikon" type="radio" :value="kunci" class="sr-only" />
                                    <IkonHias :ikon="IKON_KAD[kunci].ikon" :tema="WARNA_KAD[borang.warna].tema"
                                        :saiz="38" />
                                    <span class="sr-only">{{ IKON_KAD[kunci].label }}</span>
                                </label>
                            </div>
                        </fieldset>

                        <fieldset class="mt-4">
                            <legend class="text-[13px] font-medium text-gray-700">Warna</legend>
                            <div class="mt-2 flex flex-wrap gap-2.5">
                                <label v-for="kunci in pilihan.warna" :key="kunci" :title="WARNA_KAD[kunci].label"
                                    :class="['cursor-pointer rounded-full p-0.5 ring-2 transition', borang.warna === kunci ? 'ring-purple-600' : 'ring-transparent']">
                                    <input v-model="borang.warna" type="radio" :value="kunci" class="sr-only" />
                                    <span
                                        :class="['block w-8 h-8 rounded-full bg-gradient-to-br', WARNA_KAD[kunci].latar]"></span>
                                    <span class="sr-only">{{ WARNA_KAD[kunci].label }}</span>
                                </label>
                            </div>
                        </fieldset>

                        <div class="mt-6 flex justify-end">
                            <button type="submit" :disabled="borang.processing"
                                class="inline-flex items-center gap-2 h-11 px-6 rounded-full bg-purple-900 text-white text-sm font-medium hover:bg-purple-800 disabled:opacity-50">
                                <FontAwesomeIcon :icon="diedit ? faPenToSquare : faPlus" />
                                {{ diedit ? 'Simpan perubahan' : 'Tambah ke papan pemuka' }}
                            </button>
                        </div>
                    </form>

                    <!-- Pratonton -->
                    <aside>
                        <p class="px-1 text-[12px] font-semibold uppercase tracking-wider text-[#8E89A6]">Pratonton</p>
                        <div class="mt-2">
                            <KadTersuai :kad="borang" :boleh-klik="false" />
                        </div>
                        <p class="mt-3 px-1 text-[12px] text-[#8E89A6]">Di papan pemuka, guna butang <strong>Susun
                                kad</strong> untuk mengalih kad, atau ikon arkib untuk menyimpannya.</p>
                    </aside>
                </div>

                <!-- Senarai kad -->
                <section class="mt-8">
                    <div class="flex items-baseline justify-between px-1">
                        <h2 class="text-[17px] font-semibold">Kad anda</h2>
                        <p class="text-[13px] text-[#8E89A6]">{{ bilAktif }} dipapar · {{ kad.length - bilAktif }}
                            diarkib</p>
                    </div>

                    <div v-if="kad.length" class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <div v-for="k in kad" :key="k.id" class="relative">
                            <KadTersuai :kad="k" :boleh-klik="false" :class="k.diarkib && 'opacity-60'" />
                            <div class="absolute right-3 top-4 flex items-center gap-1">
                                <span v-if="k.diarkib"
                                    class="inline-flex items-center gap-1 h-7 px-2.5 rounded-full bg-[#F1EFF6] text-[11px] font-medium text-[#6B6680]">
                                    <FontAwesomeIcon :icon="faBoxArchive" /> Diarkib
                                </span>
                                <button type="button" @click="mulaEdit(k)" :aria-label="`Edit ${k.tajuk}`"
                                    class="grid place-items-center w-8 h-8 rounded-full bg-white/90 text-purple-800 ring-1 ring-[#E1DBF2] hover:bg-purple-50">
                                    <FontAwesomeIcon :icon="faPenToSquare" class="text-[13px]" />
                                </button>
                                <button type="button" @click="padam(k)" :aria-label="`Padam ${k.tajuk}`"
                                    class="grid place-items-center w-8 h-8 rounded-full bg-white/90 text-red-600 ring-1 ring-[#E1DBF2] hover:bg-red-50">
                                    <FontAwesomeIcon :icon="faTrashCan" class="text-[13px]" />
                                </button>
                            </div>
                        </div>
                    </div>
                    <div v-else class="mt-3 kad-kaca p-10 text-center">
                        <p class="text-[15px] font-medium">Belum ada kad tersuai</p>
                        <p class="mt-1 text-[13px] text-[#8E89A6]">Isi borang di atas untuk menambah kad pertama ke
                            papan pemuka.</p>
                    </div>

                    <p class="mt-4 px-1 text-[13px]">
                        <Link href="/dashboard" class="font-medium text-[#4B2E91] hover:underline">Lihat papan pemuka →
                        </Link>
                    </p>
                </section>
            </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Isian ungu meluncur dari kiri bila hover (gaya sidebar, warna sama dengan .butang-kilat) */
.isian-tab {
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 0;
    border-radius: 9999px;
    background: linear-gradient(145deg, #9F7AEA 0%, #7C3AED 45%, #5B21B6 100%);
    box-shadow: inset 0 -4px 10px rgba(0, 0, 0, .18), inset 0 2px 5px rgba(255, 255, 255, .5), 0 10px 20px -10px rgba(91, 33, 182, .8);
    transition: width .3s ease-out;
    z-index: 0;
}
.isian-tab::before {
    content: '';
    position: absolute;
    left: 8%;
    right: 8%;
    top: 2px;
    height: 42%;
    border-radius: 9999px;
    background: linear-gradient(180deg, rgba(255, 255, 255, .55), rgba(255, 255, 255, 0));
}
nav a:hover > .isian-tab { width: 100%; }
nav a:active { transform: scale(.96); }
@media (prefers-reduced-motion: reduce) {
    .isian-tab { transition: none; }
    nav a:active { transform: none; }
}
</style>
