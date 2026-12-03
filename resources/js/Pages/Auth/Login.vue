<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import BrandWaves from './BrandWaves.vue'
import ParticleWave from './ParticleWave.vue'
import LoadingLogo from './LoadingLogo.vue'

const photoUrl = '/asset/f9-bg.jpg'
const logoUrl = '/asset/logo.PNG'

defineProps({
    status: { type: String, default: null },
})

const form = useForm({
    mode: 'pengguna',
    no_ic: '',
    password: '',
    remember: false,
})

const isPentadbir = computed(() => form.mode === 'pentadbir')
const showPassword = ref(false)

// ---- Tukar tab: panel bertukar dengan fade + gelongsor, ketinggian kad ikut panel ----
const panelPengguna = ref(null)
const panelPentadbir = ref(null)
const panelHeight = ref(null)
const panelsReady = ref(false)
let resizeObserver = null

const measure = () => {
    const panel = isPentadbir.value ? panelPentadbir.value : panelPengguna.value
    if (panel) panelHeight.value = panel.offsetHeight
}

const switchMode = (mode) => {
    if (form.mode === mode) return
    form.mode = mode
    form.password = ''
    form.clearErrors()
    showPassword.value = false
    nextTick(() => {
        measure()
        const target = mode === 'pentadbir' ? panelPentadbir.value : panelPengguna.value
        target?.querySelector('input')?.focus({ preventScroll: true })
    })
}

watch(() => form.errors, () => nextTick(measure), { deep: true })

// Loading kekal sehingga halaman seterusnya dimuatkan; hilang jika log masuk gagal
const loggingIn = ref(false)

const submit = () => {
    loggingIn.value = true
    form.post('/login', {
        onError: () => { loggingIn.value = false },
        onCancel: () => { loggingIn.value = false },
        onFinish: () => form.reset('password'),
    })
}

onMounted(() => {
    resizeObserver = new ResizeObserver(measure)
    if (panelPengguna.value) resizeObserver.observe(panelPengguna.value)
    if (panelPentadbir.value) resizeObserver.observe(panelPentadbir.value)
    measure()
    // Hidupkan animasi ketinggian hanya selepas ukuran pertama, supaya kad tak "membesar" semasa dimuatkan
    requestAnimationFrame(() => { panelsReady.value = true })
})

onBeforeUnmount(() => {
    resizeObserver?.disconnect()
})
</script>

<template>

    <Head title="Log Masuk" />

    <div class="login-page relative min-h-screen overflow-hidden text-gray-900">
        <!-- Latar: langit cerah, foto Blok F9 di kiri bawah pudar ke langit -->
        <div class="bg-sky fixed inset-0" aria-hidden="true"></div>
        <div class="bg-photo-wrap fixed left-0 bottom-0 overflow-hidden" aria-hidden="true">
            <img :src="photoUrl" alt="" class="bg-photo absolute inset-0 w-full h-full object-cover">
        </div>
        <div class="bg-haze fixed inset-0" aria-hidden="true"></div>
        <div class="bg-dim fixed inset-0" aria-hidden="true"></div>
        <ParticleWave />

        <BrandWaves />
        <LoadingLogo :show="loggingIn" />

        <main class="relative z-10 min-h-screen w-full flex items-center justify-center px-4 py-10 lg:px-12">
            <div class="w-full max-w-7xl grid lg:grid-cols-2 gap-10 lg:gap-16 items-center">


                <!-- ============ HERO ============ -->
                <section class="hidden lg:flex flex-col lg:self-start lg:-mt-[6vh]">
                    <!-- Logo + nama kementerian -->
                    <div class="flex items-center gap-4 mb-8">
                        <img :src="logoUrl" alt="Jata Negara" class="h-16 xl:h-20 w-auto drop-shadow-md">
                        <span class="bg-white  text-white py-4 ">.</span>
                        <p class="slide-in text-xl xl:text-2xl font-bold text-white leading-tight"
                            style="font-family: 'OpenSauceOne', sans-serif;">
                            Kementerian<br>Perpaduan Negara
                        </p>
                    </div>

                    <div class="relative pl-7 space-x-3 gap-3">
                        <span class="absolute left-0 top-1 bottom-1 w-[5px] rounded-full bg-[#f5b70a]"></span>
                        <p class="slide-in delay-1 text-3xl xl:text-4xl font-bold tracking-[0.42em] text-white"
                            style="font-family: 'OpenSauceOne', sans-serif;">LAPORAN</p>
                        <h1 class="slide-in delay-2 text-6xl xl:text-7xl font-extrabold leading-none tracking-tight mt-1 text-white drop-shadow-[0_4px_18px_rgba(0,0,0,0.35)]"
                            style="font-family: 'Montserrat', sans-serif;">
                            PEGAWAI</h1>
                        <p class="slide-in delay-3 text-2xl xl:text-3xl font-bold tracking-[0.3em] mt-2 text-white">
                            BERTUGAS</p>
                    </div>

                    <p class="mt-6 pl-7 text-lg xl:text-xl font-medium text-white/90 leading-snug">
                        Laporan Pegawai Bertugas
                    </p>
                    <span class="mt-5 ml-7 block h-[5px] w-20 rounded-full bg-[#f5b70a]"></span>
                </section>

                <!-- ============ KAD LOG MASUK ============ -->
                <section class="w-full max-w-xl mx-auto lg:ml-auto">
                    <!-- Kepala untuk mobile sahaja (hero disembunyikan di skrin kecil) -->
                    <div class="lg:hidden flex flex-col items-center text-center mb-6 text-white">
                        <div class="flex items-center gap-2.5">
                            <img :src="logoUrl" alt="Jata Negara" class="h-10 w-auto drop-shadow-md">
                            <p class="slide-in text-sm font-semibold leading-tight text-left">
                                Kementerian<br>Perpaduan Negara
                            </p>
                        </div>
                        <h1
                            class="mt-3 flex flex-wrap justify-center gap-x-2 text-2xl font-extrabold tracking-tight drop-shadow-[0_2px_10px_rgba(0,0,0,0.35)]">
                            <span class="slide-in delay-1 inline-block">Laporan</span>
                            <span class="slide-in delay-2 inline-block">Pegawai</span>
                            <span class="slide-in delay-3 inline-block">Bertugas</span>
                        </h1>
                        <span class="mt-2 block h-[4px] w-14 rounded-full bg-[#f5b70a]"></span>
                    </div>

                    <div class="rounded-[2rem] shadow-[0_30px_80px_-24px_rgba(59,10,122,0.45)]">
                        <div class="rounded-[2rem] bg-white/95 backdrop-blur-xl px-6 py-8 sm:px-12 sm:py-10">

                            <p v-if="status" class="mb-4 text-sm font-medium text-green-700">{{ status }}</p>

                            <!-- <header class="flex flex-col items-center text-center">
                                <img :src="logoUrl" alt="Jata Negara" class="h-24 sm:h-28 drop-shadow-md">
                                <h2 class="mt-4 text-xl sm:text-2xl font-bold text-[#2a0a5e]">Kementerian Perpaduan
                                    Negara</h2>
                                <span
                                    class="mt-3 block h-[5px] w-20 rounded-full bg-[#f5b70a]"></span>
                                <p class="mt-3 text-lg sm:text-xl font-medium text-[#3b1570]">Laporan Pegawai Bertugas
                                </p>
                            </header> -->
                            <div>
                                <h2 class="text-2xl font-bold text-black slide-in delay-3">Log Masuk</h2>

                            </div>
                            <div>
                                <span
                                    class="text-sm font-light md:text-md sm:text-sm text-slate-500 slide-in delay-4">Sila
                                    pilih jenis
                                    login untuk
                                    meneruskan
                                    akses. </span>

                            </div>

                            <!-- Tab: penunjuk ungu menggelongsor antara dua pilihan -->
                            <div role="tablist" aria-label="Jenis log masuk"
                                class="relative mt-8 grid grid-cols-2 p-1 rounded-full bg-[#f1eafc]">
                                <span
                                    class="tab-indicator absolute top-1 bottom-1 left-1 w-[calc(50%-0.25rem)] rounded-full bg-gradient-to-r from-blue-600 to-violet-800 shadow-lg shadow-purple-900/30"
                                    :class="{ 'translate-x-full': isPentadbir }" aria-hidden="true"></span>

                                <button type="button" role="tab" :aria-selected="!isPentadbir"
                                    @click="switchMode('pengguna')"
                                    class="tab-btn relative z-10 flex items-center justify-center gap-2.5 py-2.5 rounded-full font-semibold"
                                    :class="isPentadbir ? 'text-[#3b1570] hover:text-[#5b21b6]' : 'text-white'">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="8" r="4" />
                                        <path d="M4 21a8 8 0 0 1 16 0" />
                                    </svg>
                                    Pengguna
                                </button>
                                <button type="button" role="tab" :aria-selected="isPentadbir"
                                    @click="switchMode('pentadbir')"
                                    class="tab-btn relative z-10 flex items-center justify-center gap-2.5 py-2.5 rounded-full font-semibold"
                                    :class="isPentadbir ? 'text-white' : 'text-[#3b1570] hover:text-[#5b21b6]'">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="4" y="2" width="16" height="20" rx="1" />
                                        <path
                                            d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01" />
                                    </svg>
                                    Pentadbir
                                </button>
                            </div>

                            <form @submit.prevent="submit" class="mt-7">
                                <!-- Kedua-dua panel disusun bertindih; bekas ikut tinggi panel aktif -->
                                <div class="panels relative -mx-2 px-2 overflow-hidden"
                                    :class="{ 'panels-ready': panelsReady }"
                                    :style="panelHeight ? { height: panelHeight + 'px' } : null">

                                    <!-- Panel Pengguna -->
                                    <div ref="panelPengguna" class="panel absolute inset-x-2 top-0 pb-1"
                                        :class="isPentadbir ? 'panel-off-left' : 'panel-on'" :inert="isPentadbir">
                                        <label for="no_ic_pengguna"
                                            class="block text-[15px] font-bold text-[#2a0a5e]">No Kad Pengenalan</label>
                                        <div class="relative mt-2">
                                            <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-[#4a2a7a]"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="8" r="4" />
                                                <path d="M4 21a8 8 0 0 1 16 0" />
                                            </svg>
                                            <input id="no_ic_pengguna" v-model="form.no_ic" type="text" maxlength="14"
                                                inputmode="numeric" autocomplete="username" required autofocus
                                                placeholder="Contoh: 900101101234" class="field pl-12 pr-4">
                                        </div>
                                        <p v-if="!isPentadbir && form.errors.no_ic" class="mt-2 text-sm text-red-600">{{
                                            form.errors.no_ic }}</p>
                                    </div>

                                    <!-- Panel Pentadbir -->
                                    <div ref="panelPentadbir" class="panel absolute inset-x-2 top-0 pb-1"
                                        :class="isPentadbir ? 'panel-on' : 'panel-off-right'" :inert="!isPentadbir">
                                        <label for="no_ic_pentadbir"
                                            class="block text-[15px] font-bold text-[#2a0a5e]">No Kad Pengenalan</label>
                                        <div class="relative mt-2">
                                            <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-[#4a2a7a]"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="8" r="4" />
                                                <path d="M4 21a8 8 0 0 1 16 0" />
                                            </svg>
                                            <input id="no_ic_pentadbir" v-model="form.no_ic" type="text" maxlength="14"
                                                inputmode="numeric" autocomplete="username" :required="isPentadbir"
                                                placeholder="Contoh: 900101101234" class="field pl-12 pr-4">
                                        </div>
                                        <p v-if="isPentadbir && form.errors.no_ic" class="mt-2 text-sm text-red-600">{{
                                            form.errors.no_ic }}</p>

                                        <label for="password"
                                            class="mt-5 block text-[15px] font-bold text-[#2a0a5e]">Kata Laluan</label>
                                        <div class="relative mt-2">
                                            <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-[#4a2a7a]"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="4" y="11" width="16" height="10" rx="2" />
                                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                            </svg>
                                            <input id="password" v-model="form.password"
                                                :type="showPassword ? 'text' : 'password'"
                                                autocomplete="current-password" :required="isPentadbir"
                                                placeholder="Kata laluan" class="field pl-12 pr-12">
                                            <button type="button" @click="showPassword = !showPassword"
                                                class="absolute right-3 top-1/2 -translate-y-1/2 p-1 rounded-md text-[#4a2a7a]/70 hover:text-[#2a0a5e] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#5b21b6]"
                                                :aria-label="showPassword ? 'Sembunyikan kata laluan' : 'Tunjukkan kata laluan'">
                                                <svg v-if="!showPassword" class="w-5 h-5" viewBox="0 0 24 24"
                                                    fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                                                    <circle cx="12" cy="12" r="3" />
                                                </svg>
                                                <svg v-else class="w-5 h-5" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.8">
                                                    <path
                                                        d="M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M9.9 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6" />
                                                </svg>
                                            </button>
                                        </div>
                                        <!-- <p v-if="form.errors.password" class="mt-2 text-sm text-red-600">{{
                                            form.errors.password }}</p>
                                        <p class="mt-3 text-sm text-[#4a2a7a]">Untuk PKA dan Superadmin sahaja.</p> -->
                                    </div>
                                </div>

                                <label class="mt-5 inline-flex items-center gap-2.5 cursor-pointer select-none">
                                    <input v-model="form.remember" type="checkbox"
                                        class="w-5 h-5 rounded border-[#3b1570]/60 text-[#4a138f] focus:ring-[#4a138f]/30">
                                    <span class="text-[15px] text-[#2a0a5e]">Ingat Saya</span>
                                </label>

                                <button type="submit" :disabled="form.processing"
                                    class="mt-7 w-full flex items-center justify-center gap-3 py-3.5 rounded-full bg-gradient-to-r from-blue-600 to-violet-800 text-white text-lg font-bold shadow-[0_12px_28px_-8px_rgba(91,26,154,0.7)] hover:brightness-110 active:scale-[0.99] disabled:opacity-70 disabled:cursor-wait focus:outline-none focus-visible:ring-4 focus-visible:ring-purple-400/50 transition">
                                    <svg v-if="form.processing" class="w-5 h-5 animate-spin" viewBox="0 0 24 24"
                                        fill="none">
                                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3"
                                            stroke-width="3" />
                                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3"
                                            stroke-linecap="round" />
                                    </svg>
                                    <svg v-else class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4" />
                                        <path d="M10 17l5-5-5-5" />
                                        <path d="M15 12H3" />
                                    </svg>
                                    Log Masuk
                                </button>
                            </form>
                        </div>
                    </div>

                    <p class="mt-4 text-center text-sm text-white/70">&copy; {{ new Date().getFullYear() }}
                        Kementerian
                        Perpaduan Negara</p>
                </section>
            </div>
        </main>
    </div>
</template>

<style>
@font-face {
    font-family: 'Poppins';
    src: url('/asset/fonts/Poppins-Regular.ttf') format('truetype');
    font-weight: 400;
    font-display: swap;
}

@font-face {
    font-family: 'Poppins';
    src: url('/asset/fonts/Poppins-Medium.ttf') format('truetype');
    font-weight: 500;
    font-display: swap;
}

@font-face {
    font-family: 'Poppins';
    src: url('/asset/fonts/Poppins-SemiBold.ttf') format('truetype');
    font-weight: 600;
    font-display: swap;
}

@font-face {
    font-family: 'Poppins';
    src: url('/asset/fonts/Poppins-Bold.ttf') format('truetype');
    font-weight: 700;
    font-display: swap;
}

@font-face {
    font-family: 'Poppins';
    src: url('/asset/fonts/Poppins-ExtraBold.ttf') format('truetype');
    font-weight: 800;
    font-display: swap;
}
</style>

<style scoped>
.login-page {
    font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
}

.field {
    display: block;
    width: 100%;
    padding-top: .875rem;
    padding-bottom: .875rem;
    border-radius: 9999px;
    background: #fff;
    border: 1px solid #ddd0f3;
    color: #2a0a5e;
    box-shadow: 0 1px 2px rgb(42 10 94 / .06);
    transition: border-color .2s, box-shadow .2s;
}

.field::placeholder {
    color: #9ca3af;
}

.field:focus {
    outline: none;
    border-color: #5b21b6;
    box-shadow: 0 0 0 3px rgb(91 33 182 / .2);
}

/* Teks menggelongsor masuk dari kiri, ikut giliran */
.slide-in {
    opacity: 0;
    animation: slide-right .8s cubic-bezier(.22, 1, .36, 1) forwards;
}

.delay-1 {
    animation-delay: .35s;
}

.delay-2 {
    animation-delay: .7s;
}

.delay-3 {
    animation-delay: 1.05s;
}

.delay-4 {
    animation-delay: 1.10s;
}

@keyframes slide-right {
    from {
        opacity: 0;
        transform: translateX(-48px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

/* Tab & panel */
.tab-indicator {
    transition: transform .45s cubic-bezier(.65, 0, .35, 1);
}

.tab-btn {
    transition: color .3s ease;
}

.panels-ready {
    transition: height .45s cubic-bezier(.65, 0, .35, 1);
}

.panel {
    transition: opacity .35s ease, transform .45s cubic-bezier(.65, 0, .35, 1);
}

.panel-on {
    opacity: 1;
    transform: none;
}

.panel-off-left {
    opacity: 0;
    transform: translateX(-2rem);
    pointer-events: none;
}

.panel-off-right {
    opacity: 0;
    transform: translateX(2rem);
    pointer-events: none;
}

/* ---- Latar ---- */
.bg-sky {
    background: linear-gradient(175deg, #8fb8ec 0%, #b4d0f3 30%, #dde8fa 58%, #f4f1fd 82%, #f7f3ff 100%);
}

.bg-photo-wrap {
    width: min(64vw, 1050px);
    aspect-ratio: 1;
    -webkit-mask-image:
        linear-gradient(to right, #000 55%, transparent 100%),
        linear-gradient(to bottom, transparent 0%, #000 30%);
    -webkit-mask-composite: source-in;
    mask-image:
        linear-gradient(to right, #000 55%, transparent 100%),
        linear-gradient(to bottom, transparent 0%, #000 30%);
    mask-composite: intersect;
}

.bg-photo {
    object-position: center bottom;
    filter: saturate(1.05) brightness(1.04);
    transform-origin: 30% 90%;
    animation: slow-zoom 40s ease-in-out infinite alternate;
}

@keyframes slow-zoom {
    from {
        transform: scale(1);
    }

    to {
        transform: scale(1.06);
    }
}

/* Lapisan gelap supaya animasi partikel menonjol */
.bg-dim {
    background:
        linear-gradient(90deg, rgb(18 5 42 / .6) 0%, rgb(26 8 60 / .42) 45%, rgb(26 8 60 / .32) 100%),
        linear-gradient(to bottom, rgb(18 5 42 / .15) 0%, transparent 50%, rgb(18 5 42 / .25) 100%);
}

/* Cerahkan langit: kiri atas untuk teks hero, kanan untuk kad */
.bg-haze {
    background:
        radial-gradient(ellipse 40% 34% at 22% 16%, rgb(255 255 255 / .6), transparent 70%);
}

@media (prefers-reduced-motion: reduce) {

    .tab-indicator,
    .tab-btn,
    .panels-ready,
    .panel {
        transition: none;
    }

    .bg-photo {
        animation: none;
    }

    .slide-in {
        animation: none;
        opacity: 1;
    }
}
</style>
