<script setup>
import { computed, ref } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '../../Layouts/AppLayout.vue'
import MobileBottomNav from '../Components/MobileBottomNav.vue'
import HiasanBawah from '../Components/HiasanBawah.vue'
import ButangMata from '../Components/ButangMata.vue'
import KandunganProfil from './KandunganProfil.vue'
import { useIsMobile } from '../../composables/useIsMobile.js'

const props = defineProps({ user: Object, status: String })

// Pegawai Bertugas di telefon dapat paparan mobile (sama seperti dashboard)
const isMobile = useIsMobile()
const paparanMobile = computed(() => props.user?.role === 'pegawai_bertugas' && isMobile.value)

const inisial = computed(() => props.user?.name?.charAt(0)?.toUpperCase() ?? 'U')
const labelPeranan = computed(() => (props.user?.role ?? '').replace(/_/g, ' '))
const sejak = computed(() => props.user?.created_at
    ? new Date(props.user.created_at).toLocaleDateString('ms-MY', { month: 'long', year: 'numeric' })
    : null)

const profil = useForm({ name: props.user.name, no_ic: props.user.no_ic })
const simpanProfil = () => profil.patch('/profile', { preserveScroll: true })

const kataLaluan = useForm({ current_password: '', password: '', password_confirmation: '' })

// Kata laluan sementara (dari e-mel / reset Pentadbir): medan "Semasa" tidak diperlukan
const page = usePage()
const perluKataLaluanSemasa = computed(() => !(page.props.kataLaluan?.dijana || page.props.kataLaluan?.sementara))

// Ikon mata: tunjuk / sembunyi setiap medan kata laluan
const tunjuk = ref({ semasa: false, baharu: false, sahkan: false })
const simpanKataLaluan = () =>
    kataLaluan.put('/password', {
        errorBag: 'updatePassword',
        preserveScroll: true,
        onSuccess: () => kataLaluan.reset(),
    })







</script>

<template>
    <!-- ================= MOBILE: Pegawai Bertugas ================= -->
    <div v-if="paparanMobile"
        class="relative isolate mx-auto min-h-[100dvh] w-full max-w-md overflow-x-hidden bg-[#f4f8fe] px-4 pb-36 font-jakarta text-[#0e1e3b] antialiased">

        <!-- Tajuk besar + teks hantu di belakang -->
        <header class="relative pt-[max(env(safe-area-inset-top),28px)]">
            <span aria-hidden="true"
                class="pointer-events-none absolute -right-2 top-6 select-none text-[120px] font-extrabold leading-none tracking-[-0.05em] text-[#0e1e3b]/[0.04]">Profil</span>
            <h1 class="relative px-1 text-[48px] font-semibold leading-none tracking-[-0.04em]">Profil</h1>
            <p class="relative mt-2 px-1 text-[13px] text-[#5a6a85]">
                V1.0 -Sistem Pegawai Bertugas
            </p>
        </header>

        <!-- Kad identiti -->
        <section
            class="mt-5 flex items-center gap-4 rounded-[28px] bg-white p-4 shadow-[0_6px_20px_rgba(27,58,107,0.06)]">
            <span
                class="grid size-[72px] shrink-0 place-items-center rounded-full bg-gradient-to-br from-blue-600 to-violet-800 text-[28px] font-bold text-white ring-4 ring-[#eef3fb]">
                {{ inisial }}
            </span>
            <span class="min-w-0">
                <span class="block truncate text-[12px] font-semibold leading-tight tracking-[-0.02em]">{{ user.name
                }}</span>
                <span class="mt-0.5 block text-[12px] tabular-nums text-[#5a6a85]">No. KP {{ user.no_ic }}</span>
                <span
                    class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-[#3a86ff] to-[#1a5fd6] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                    <font-awesome-icon icon="user" class="text-[9px]" /> {{ labelPeranan }}
                </span>
            </span>
        </section>

        <!-- Maklumat profil -->
        <form @submit.prevent="simpanProfil"
            class="mt-3 rounded-[28px] bg-white px-5 pb-4 pt-4 shadow-[0_6px_20px_rgba(27,58,107,0.06)]">
            <div class="flex items-baseline justify-between">
                <h2 class="text-[12px] font-semibold uppercase tracking-[0.08em] text-[#8a97ad]">Maklumat profil</h2>
                <span v-if="profil.recentlySuccessful"
                    class="text-[12px] font-semibold text-emerald-600">Disimpan</span>
            </div>
            <label class="mt-3 flex items-center justify-between gap-4 border-b border-[#eef2f8] py-3">
                <span class="shrink-0 text-[14px]">Nama</span>
                <input v-model="profil.name" type="text" required
                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-right text-[15px] font-semibold focus:ring-0">
            </label>
            <p v-if="profil.errors.name" class="mt-1 text-right text-[11px] text-red-600">{{ profil.errors.name }}</p>
            <label class="flex items-center justify-between gap-4 py-3">
                <span class="shrink-0 text-[14px]">No. Kad Pengenalan</span>
                <input v-model="profil.no_ic" type="text" required inputmode="numeric"
                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-right text-[15px] font-semibold tabular-nums focus:ring-0">
            </label>
            <p v-if="profil.errors.no_ic" class="text-right text-[11px] text-red-600">{{ profil.errors.no_ic }}</p>
            <!-- Bahagian: baca sahaja (ditetapkan oleh pentadbir, bukan sebahagian borang profil) -->
            <div class="flex items-center justify-between gap-4 border-t border-[#eef2f8] py-3">
                <span class="shrink-0 text-[14px]">Bahagian</span>
                <span class="min-w-0 truncate text-right text-[10px] font-semibold text-black">
                    {{ user.bahagian?.nama_bahagian ?? user.bahagian?.kod_bahagian ?? '-' }}
                </span>
            </div>
            <button :disabled="profil.processing"
                class="mt-2 h-11 w-full rounded-2xl bg-[#eef3fb] text-[14px] font-semibold text-[#1a5fd6] transition active:scale-[0.98] disabled:opacity-50">
                Simpan
            </button>
        </form>

        <!-- Tukar kata laluan -->
        <form @submit.prevent="simpanKataLaluan"
            class="mt-3 rounded-[28px] bg-white px-5 pb-4 pt-4 shadow-[0_6px_20px_rgba(27,58,107,0.06)]">
            <div class="flex items-baseline justify-between">
                <h2 class="text-[12px] font-semibold uppercase tracking-[0.08em] text-[#8a97ad]">Tukar kata laluan</h2>
                <span v-if="kataLaluan.recentlySuccessful"
                    class="text-[12px] font-semibold text-emerald-600">Disimpan</span>
            </div>
            <template v-if="perluKataLaluanSemasa">
                <label class="mt-3 flex items-center justify-between gap-4 border-b border-[#eef2f8] py-3">
                    <span class="shrink-0 text-[14px]">Semasa</span>
                    <input v-model="kataLaluan.current_password" :type="tunjuk.semasa ? 'text' : 'password'" autocomplete="current-password"
                        placeholder="••••••"
                        class="min-w-0 flex-1 border-0 bg-transparent p-0 text-right text-[15px] font-semibold placeholder:text-[#c3cbd8] focus:ring-0">
                    <ButangMata :tunjuk="tunjuk.semasa" @togol="tunjuk.semasa = !tunjuk.semasa" />
                </label>
                <p v-if="kataLaluan.errors.current_password" class="mt-1 text-right text-[11px] text-red-600">{{
                    kataLaluan.errors.current_password }}</p>
            </template>
            <label class="flex items-center justify-between gap-4 border-b border-[#eef2f8] py-3"
                :class="!perluKataLaluanSemasa && 'mt-3'">
                <span class="shrink-0 text-[14px]">Baharu</span>
                <input v-model="kataLaluan.password" :type="tunjuk.baharu ? 'text' : 'password'" autocomplete="new-password" placeholder="••••••"
                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-right text-[15px] font-semibold placeholder:text-[#c3cbd8] focus:ring-0">
                <ButangMata :tunjuk="tunjuk.baharu" @togol="tunjuk.baharu = !tunjuk.baharu" />
            </label>
            <p v-if="kataLaluan.errors.password" class="mt-1 text-right text-[11px] text-red-600">{{
                kataLaluan.errors.password
            }}</p>
            <label class="flex items-center justify-between gap-4 py-3">
                <span class="shrink-0 text-[14px]">Sahkan</span>
                <input v-model="kataLaluan.password_confirmation" :type="tunjuk.sahkan ? 'text' : 'password'" autocomplete="new-password"
                    placeholder="••••••"
                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-right text-[15px] font-semibold placeholder:text-[#c3cbd8] focus:ring-0">
                <ButangMata :tunjuk="tunjuk.sahkan" @togol="tunjuk.sahkan = !tunjuk.sahkan" />
            </label>
            <button :disabled="kataLaluan.processing"
                class="mt-2 h-11 w-full rounded-2xl bg-[#eef3fb] text-[14px] font-semibold text-[#1a5fd6] transition active:scale-[0.98] disabled:opacity-50">
                Simpan
            </button>
        </form>

        <!-- Log keluar -->
        <form @submit.prevent="router.post('/logout')" class="mt-3">
            <button
                class="flex h-14 w-full items-center justify-center gap-2 rounded-[28px] bg-red-500 text-[15px] font-semibold text-white shadow-[0_6px_20px_rgba(27,58,107,0.06)] transition active:scale-[0.98]">
                <font-awesome-icon icon="arrow-right-from-bracket" /> Log keluar
            </button>
        </form>

        <!-- Padam akaun -->
        <!-- <section class="mt-3 rounded-[28px] bg-white px-5 py-4 shadow-[0_6px_20px_rgba(27,58,107,0.06)]">
            <h2 class="text-[12px] font-semibold uppercase tracking-[0.08em] text-[#8a97ad]">Padam akaun</h2>
            <p class="mt-2 text-[13px] text-[#5a6a85]">Semua data akaun akan dipadam secara kekal.</p>

            <button v-if="!sahPadam" @click="sahPadam = true" class="mt-3 text-[14px] font-semibold text-red-600">Padam
                akaun</button>

            <form v-else @submit.prevent="padamAkaun" class="mt-3 space-y-3">
                <input v-model="padam.password" type="password" placeholder="Kata laluan untuk sahkan" required
                    class="block w-full rounded-2xl border-0 bg-[#f4f8fe] px-4 py-3 text-[14px] focus:ring-2 focus:ring-red-300">
                <p v-if="padam.errors.password" class="text-[11px] text-red-600">{{ padam.errors.password }}</p>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="sahPadam = false; padam.reset()"
                        class="h-11 rounded-2xl bg-[#eef2f8] text-[14px] font-semibold text-[#5a6a85]">Batal</button>
                    <button :disabled="padam.processing"
                        class="h-11 rounded-2xl bg-red-600 text-[14px] font-semibold text-white disabled:opacity-50">Sahkan
                        padam</button>
                </div>
            </form>
        </section> -->

        <HiasanBawah />
        <MobileBottomNav aktif="profil" />
    </div>


    <!-- ================= DESKTOP / peranan lain: reka bentuk sama seperti mobile ================= -->
    <AppLayout v-else title="Profil">
        <div class="mx-auto w-full max-w-5xl text-[#0e1e3b]">
            <!-- Tajuk besar + teks hantu di belakang -->
            <header class="relative overflow-hidden px-1 pt-2">
                <span aria-hidden="true"
                    class="pointer-events-none absolute right-0 -top-2 select-none text-[140px] font-extrabold leading-none tracking-[-0.05em] text-[#0e1e3b]/[0.04]">Profil</span>
                <h1 class="relative text-[48px] font-semibold leading-none tracking-[-0.04em]">Profil</h1>
                <p class="relative mt-2 text-[13px] text-[#5a6a85]">V1.0 - Sistem Pegawai Bertugas</p>
            </header>

            <KandunganProfil :user="user" class="mt-6" />
        </div>
    </AppLayout>
</template>
