<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import { nextTick, onMounted, reactive, ref, watch } from 'vue'
import axios from 'axios'
import BrandWaves from './BrandWaves.vue'
import ParticleWave from './ParticleWave.vue'
import LoadingLogo from './LoadingLogo.vue'

const photoUrl = '/asset/f9-bg.jpg'
const logoUrl = '/asset/logo.PNG'

const props = defineProps({
    status: { type: String, default: null },
    statusRalat: { type: String, default: null },
    noIcAwal: { type: String, default: null },        // dari ikon salin dalam e-mel pengaktifan
    kataLaluanSalin: { type: String, default: null }, // kata laluan sementara untuk panel salin
})

const form = useForm({
    no_ic: props.noIcAwal ?? '',
    password: '',
    remember: false,
})

const showPassword = ref(false)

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

// ---- Semak status akaun semasa menaip No. KP ----
const semakan = reactive({ memproses: false, status: '', mesej: '', noIc: '' })
const inputKataLaluan = ref(null)
let pemasaSemak = null

const noIcBersih = (v) => (v ?? '').replace(/[^0-9A-Za-z]/g, '')

const semakAkaun = async () => {
    const noIc = noIcBersih(form.no_ic)
    if (noIc.length < 3 || noIc === semakan.noIc) return
    semakan.noIc = noIc
    semakan.memproses = true
    semakan.mesej = ''
    try {
        const { data } = await axios.post('/akaun/semak', { no_ic: noIc })
        if (noIc !== noIcBersih(form.no_ic)) return // pengguna sudah menaip No. KP lain
        semakan.status = data.status
        semakan.mesej = data.mesej ?? ''
        if (data.status === 'belum_aktif') bukaPopup('aktifkan')
        if (data.status === 'aktif') nextTick(() => inputKataLaluan.value?.focus())
    } catch {
        semakan.status = ''
        semakan.noIc = '' // benarkan cuba semula
    } finally {
        semakan.memproses = false
    }
}

// No. KP 12 digit: semak automatik selepas berhenti menaip; ID lain (cth. "admin") disemak semasa keluar medan
watch(() => form.no_ic, (v) => {
    clearTimeout(pemasaSemak)
    if (noIcBersih(v) !== semakan.noIc) { semakan.status = ''; semakan.mesej = '' }
    if (noIcBersih(v).length >= 12) pemasaSemak = setTimeout(semakAkaun, 400)
})

// ---- Popup: aktifkan akaun / lupa kata laluan ----
// mod: aktifkan | lupa | dihantar
const popup = reactive({ buka: false, mod: 'aktifkan', no_ic: '', memproses: false, ralat: '', hasil: null })
const inputPopup = ref(null)

const bukaPopup = (mod) => {
    Object.assign(popup, { buka: true, mod, no_ic: noIcBersih(form.no_ic), memproses: false, ralat: '', hasil: null })
    nextTick(() => inputPopup.value?.focus())
}
const tutupPopup = () => {
    const dihantar = popup.mod === 'dihantar'
    popup.buka = false
    if (dihantar) nextTick(() => inputKataLaluan.value?.focus())
}

const hantarPermintaan = async () => {
    popup.memproses = true
    popup.ralat = ''
    try {
        const { data } = await axios.post('/akaun/aktif', { no_ic: popup.no_ic })
        popup.hasil = data
        popup.mod = 'dihantar'
        form.no_ic = popup.no_ic
        semakan.noIc = noIcBersih(popup.no_ic)
        semakan.status = data.jenis === 'kata_laluan' ? 'menunggu' : 'aktif'
    } catch (e) {
        popup.ralat = e.response?.data?.message ?? 'Permintaan gagal. Sila cuba lagi.'
    } finally {
        popup.memproses = false
    }
}

// ---- Panel salin kata laluan (dibuka dari ikon salin dalam e-mel) ----
// Salin -> tanda ✓ -> kad menggelongsor ke borang log masuk (No. KP sudah diisi)
const paparSalin = ref(!!props.kataLaluanSalin)
const disalin = ref(false)
const salinGagal = ref(false)

// navigator.clipboard hanya wujud di HTTPS; di HTTP (alamat IP pelayan) guna cara lama
const salinTeks = async (teks) => {
    if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(teks)
        return
    }
    const kotak = document.createElement('textarea')
    kotak.value = teks
    kotak.setAttribute('readonly', '')
    Object.assign(kotak.style, { position: 'fixed', top: '0', left: '0', opacity: '0' })
    document.body.appendChild(kotak)
    kotak.focus()
    kotak.setSelectionRange(0, teks.length) // iOS perlukan julat pilihan
    const ok = document.execCommand('copy')
    document.body.removeChild(kotak)
    if (!ok) throw new Error('salin gagal')
}

const salinKataLaluan = async () => {
    salinGagal.value = false
    try {
        await salinTeks(props.kataLaluanSalin)
        disalin.value = true
        setTimeout(() => {
            paparSalin.value = false
            setTimeout(() => inputKataLaluan.value?.focus(), 450) // selepas animasi gelongsor
        }, 900)
    } catch {
        salinGagal.value = true
    }
}

onMounted(() => {
    if (!props.noIcAwal) return
    semakan.noIc = noIcBersih(props.noIcAwal)
    semakan.status = 'aktif' // tanda ✓ sahaja
    if (!paparSalin.value) nextTick(() => inputKataLaluan.value?.focus())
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
                        <p class="slide-in delay-1 text-3xl xl:text-4xl font-bold  text-white"
                            style="font-family: 'OpenSauceOne', sans-serif;">Sistem</p>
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

                            <p v-if="status" class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ status }}</p>
                            <p v-if="statusRalat" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ statusRalat }}</p>

                            <!-- <header class="flex flex-col items-center text-center">
                                <img :src="logoUrl" alt="Jata Negara" class="h-24 sm:h-28 drop-shadow-md">
                                <h2 class="mt-4 text-xl sm:text-2xl font-bold text-[#2a0a5e]">Kementerian Perpaduan
                                    Negara</h2>
                                <span
                                    class="mt-3 block h-[5px] w-20 rounded-full bg-[#f5b70a]"></span>
                                <p class="mt-3 text-lg sm:text-xl font-medium text-[#3b1570]">Laporan Pegawai Bertugas
                                </p>
                            </header> -->
                            <Transition name="slaid" mode="out-in">
                            <!-- Panel salin kata laluan (dari ikon salin dalam e-mel pengaktifan) -->
                            <div v-if="paparSalin" key="salin">
                                <h2 class="text-2xl font-bold text-black">Kata laluan sementara</h2>
                                <span class="text-sm font-light text-slate-500">Salin kata laluan anda untuk log masuk.</span>

                                <div class="mt-7 flex items-center gap-2 rounded-2xl border border-dashed border-[#4a2a7a]/40 bg-[#f6f2fd] p-2 pl-5">
                                    <span class="flex-1 select-all break-all font-mono text-2xl font-bold tracking-wider text-[#2a0a5e]">{{ kataLaluanSalin }}</span>
                                    <button type="button" @click="salinKataLaluan" :aria-label="disalin ? 'Disalin' : 'Salin kata laluan'"
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-white transition active:scale-90"
                                        :class="disalin ? 'bg-green-600' : 'bg-gradient-to-r from-blue-600 to-violet-800'">
                                        <svg v-if="!disalin" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="9" y="9" width="12" height="12" rx="2" />
                                            <path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1" />
                                        </svg>
                                        <svg v-else class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M5 13l4 4L19 7" />
                                        </svg>
                                    </button>
                                </div>
                                <p class="mt-3 h-5 text-sm" aria-live="polite">
                                    <span v-if="disalin" class="font-semibold text-green-700">Disalin. Membuka halaman log masuk...</span>
                                    <span v-else-if="salinGagal" class="text-red-600">Tidak dapat menyalin. Tekan lama pada kata laluan untuk salin.</span>
                                </p>
                            </div>

                            <div v-else key="login">
                            <div>
                                <h2 class="text-2xl font-bold text-black slide-in delay-3">Log Masuk</h2>

                            </div>
                            <div>
                                <span class="text-sm font-light text-slate-500 slide-in delay-4">Masukkan No. Kad Pengenalan dan kata laluan anda.</span>

                            </div>

                            <form @submit.prevent="submit" class="mt-7">
                                <label for="no_ic" class="block text-[15px] font-bold text-[#2a0a5e]">No Kad Pengenalan</label>
                                <div class="relative mt-2">
                                    <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-[#4a2a7a]"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="8" r="4" />
                                        <path d="M4 21a8 8 0 0 1 16 0" />
                                    </svg>
                                    <input id="no_ic" v-model="form.no_ic" type="text" maxlength="14"
                                        inputmode="numeric" autocomplete="username" required autofocus
                                        @blur="semakAkaun"
                                        placeholder="Contoh: 900101101234" class="field pl-12 pr-12">
                                    <!-- Status semakan akaun -->
                                    <span class="absolute right-4 top-1/2 -translate-y-1/2" aria-live="polite">
                                        <svg v-if="semakan.memproses" class="w-5 h-5 animate-spin text-[#5b21b6]" viewBox="0 0 24 24" fill="none" aria-label="Menyemak akaun">
                                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                                            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                        </svg>
                                        <svg v-else-if="semakan.status === 'aktif' || semakan.status === 'menunggu'" class="w-5 h-5 text-green-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-label="Akaun dijumpai">
                                            <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </span>
                                </div>
                                <p v-if="form.errors.no_ic" class="mt-2 text-sm text-red-600">{{ form.errors.no_ic }}</p>
                                <p v-else-if="semakan.mesej" class="mt-2 text-sm text-red-600">{{ semakan.mesej }}</p>
                                <p v-else-if="semakan.status === 'menunggu'" class="mt-2 text-sm text-slate-600">
                                    Kata laluan telah dihantar ke e-mel anda.
                                    <button type="button" @click="bukaPopup('aktifkan')" class="font-semibold text-[#5b21b6] hover:underline">Hantar semula</button>
                                </p>
                                <p v-else-if="semakan.status === 'belum_aktif' && !popup.buka" class="mt-2 text-sm text-slate-600">
                                    Akaun belum diaktifkan.
                                    <button type="button" @click="bukaPopup('aktifkan')" class="font-semibold text-[#5b21b6] hover:underline">Aktifkan sekarang</button>
                                </p>

                                <label for="password" class="mt-5 block text-[15px] font-bold text-[#2a0a5e]">Kata Laluan</label>
                                <div class="relative mt-2">
                                    <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-[#4a2a7a]"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="4" y="11" width="16" height="10" rx="2" />
                                        <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                    </svg>
                                    <input id="password" ref="inputKataLaluan" v-model="form.password"
                                        :type="showPassword ? 'text' : 'password'"
                                        autocomplete="current-password" required
                                        placeholder="Kata laluan" class="field pl-12 pr-12">
                                    <button type="button" @click="showPassword = !showPassword"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 p-1 rounded-md text-[#4a2a7a]/70 hover:text-[#2a0a5e] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#5b21b6]"
                                        :aria-label="showPassword ? 'Sembunyikan kata laluan' : 'Tunjukkan kata laluan'">
                                        <svg v-if="!showPassword" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <svg v-else class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M9.9 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6" />
                                        </svg>
                                    </button>
                                </div>
                                <p v-if="form.errors.password" class="mt-2 text-sm text-red-600">{{ form.errors.password }}</p>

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

                                <p class="mt-5 text-center text-sm text-slate-600">
                                    <button type="button" @click="bukaPopup('lupa')"
                                        class="font-semibold text-[#5b21b6] hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#5b21b6] rounded">
                                        Lupa kata laluan?
                                    </button>
                                </p>
                            </form>
                            </div>
                            </Transition>
                        </div>
                    </div>

                    <p class="mt-4 text-center text-sm text-white/70">&copy; {{ new Date().getFullYear() }}
                        Kementerian
                        Perpaduan Negara</p>
                </section>
            </div>
        </main>

        <!-- Popup aktifkan akaun / lupa kata laluan -->
        <div v-if="popup.buka" class="fixed inset-0 z-50 flex items-center justify-center px-4" role="dialog" aria-modal="true" aria-labelledby="tajuk-popup">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="tutupPopup"></div>
            <div class="relative w-full max-w-md rounded-3xl bg-white p-6 sm:p-8 shadow-2xl">
                <button type="button" @click="tutupPopup" class="absolute right-4 top-4 p-1 text-slate-400 hover:text-slate-700" aria-label="Tutup">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6L6 18" /></svg>
                </button>

                <!-- Hasil: kata laluan / pautan sudah dihantar -->
                <div v-if="popup.mod === 'dihantar'" class="flex flex-col items-center text-center">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-green-100 text-green-600">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16v12H4z" /><path d="M4 7l8 6 8-6" /></svg>
                    </span>
                    <h3 id="tajuk-popup" class="mt-4 text-xl font-bold text-[#2a0a5e]">Semak e-mel anda</h3>
                    <p v-if="popup.hasil?.jenis === 'kata_laluan'" class="mt-2 text-sm text-slate-600">
                        Kata laluan telah dihantar ke <strong class="text-slate-900">{{ popup.hasil.emel }}</strong>.
                        Salin kata laluan itu dan tampal di ruang <strong>Kata Laluan</strong> untuk log masuk.
                    </p>
                    <p v-else class="mt-2 text-sm text-slate-600">
                        Pautan untuk menetapkan kata laluan baharu telah dihantar ke <strong class="text-slate-900">{{ popup.hasil?.emel }}</strong>
                        (sah {{ popup.hasil?.minit }} minit). Kata laluan semasa anda masih boleh digunakan.
                    </p>
                    <p v-if="popup.hasil?.jenis === 'kata_laluan'" class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        Kata laluan ini sah {{ popup.hasil.hari }} hari. Sila tukar kepada kata laluan anda sendiri di halaman Profil selepas log masuk.
                    </p>
                    <p class="mt-3 text-xs text-slate-500">E-mel mungkin mengambil masa seminit. Semak juga folder spam.</p>
                    <button type="button" @click="tutupPopup"
                        class="mt-6 w-full py-3 rounded-full bg-gradient-to-r from-blue-600 to-violet-800 text-white font-bold hover:brightness-110">
                        Kembali ke log masuk
                    </button>
                </div>

                <!-- Aktifkan / lupa kata laluan -->
                <template v-else>
                    <h3 id="tajuk-popup" class="text-xl font-bold text-[#2a0a5e]">
                        {{ popup.mod === 'aktifkan' ? 'Sila aktifkan akaun anda' : 'Lupa kata laluan' }}
                    </h3>
                    <p class="mt-2 text-sm text-slate-600">
                        <template v-if="popup.mod === 'aktifkan'">Akaun anda belum diaktifkan. Kata laluan akan dijana dan dihantar ke e-mel rasmi anda.</template>
                        <template v-else>Masukkan No. Kad Pengenalan. Pautan untuk menetapkan kata laluan baharu akan dihantar ke e-mel rasmi anda.</template>
                    </p>
                    <form @submit.prevent="hantarPermintaan" class="mt-5">
                        <label for="no_ic_popup" class="block text-sm font-bold text-[#2a0a5e]">No Kad Pengenalan</label>
                        <input id="no_ic_popup" ref="inputPopup" v-model="popup.no_ic" type="text" maxlength="14" inputmode="numeric"
                            required placeholder="Contoh: 900101101234" class="field mt-2 px-4">
                        <p v-if="popup.ralat" class="mt-2 text-sm text-red-600">{{ popup.ralat }}</p>
                        <button type="submit" :disabled="popup.memproses"
                            class="mt-5 w-full flex items-center justify-center gap-2 py-3 rounded-full bg-gradient-to-r from-blue-600 to-violet-800 text-white font-bold hover:brightness-110 disabled:opacity-70 disabled:cursor-wait">
                            <svg v-if="popup.memproses" class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3" />
                                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                            </svg>
                            {{ popup.memproses ? 'Menghantar...' : (popup.mod === 'aktifkan' ? 'Aktifkan & hantar kata laluan' : 'Hantar pautan ke e-mel') }}
                        </button>
                    </form>
                </template>
            </div>
        </div>
    </div>
</template>

<style>
/* Gelongsor panel salin -> borang log masuk */
.slaid-enter-active,
.slaid-leave-active {
    transition: transform 0.4s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.3s ease;
}
.slaid-leave-to {
    transform: translateX(-40px);
    opacity: 0;
}
.slaid-enter-from {
    transform: translateX(40px);
    opacity: 0;
}
@media (prefers-reduced-motion: reduce) {
    .slaid-enter-active,
    .slaid-leave-active { transition: opacity 0.2s ease; }
    .slaid-leave-to,
    .slaid-enter-from { transform: none; }
}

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
