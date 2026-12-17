<script setup>
/**
 * Isi halaman profil (desktop): kad identiti, maklumat profil & tukar kata laluan.
 * Dikongsi oleh Profile/Edit dan Tetapan (seksyen Profil).
 */
import { computed, ref } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import ButangMata from '../Components/ButangMata.vue'
import AvatarNama from '../Components/AvatarNama.vue'
import PilihAvatar from './PilihAvatar.vue'

const props = defineProps({ user: { type: Object, required: true } })

const labelPeranan = computed(() => (props.user?.role ?? '').replace(/_/g, ' '))
const sejak = computed(() => props.user?.created_at
    ? new Date(props.user.created_at).toLocaleDateString('ms-MY', { month: 'long', year: 'numeric' })
    : null)

// Avatar: seed pilihan pengguna, atau ID sebagai lalai
const seedAvatar = computed(() => props.user.avatar || String(props.user.id))
const modalAvatar = ref(false)

const profil = useForm({ name: props.user.name, no_ic: props.user.no_ic })
const simpanProfil = () => profil.patch('/profile', { preserveScroll: true })

const kataLaluan = useForm({ current_password: '', password: '', password_confirmation: '' })

// Kata laluan sementara (dari e-mel / reset Pentadbir): medan "Semasa" tidak diperlukan
const page = usePage()
const perluKataLaluanSemasa = computed(() => !(page.props.kataLaluan?.dijana || page.props.kataLaluan?.sementara))

const tunjuk = ref({ semasa: false, baharu: false, sahkan: false })
const simpanKataLaluan = () =>
    kataLaluan.put('/password', {
        errorBag: 'updatePassword',
        preserveScroll: true,
        onSuccess: () => kataLaluan.reset(),
    })
</script>

<template>
    <div class="grid gap-4 lg:grid-cols-[320px_minmax(0,1fr)]">
        <!-- Lajur kiri: kad identiti + log keluar -->
        <div class="space-y-4">
            <section class="flex flex-col items-center rounded-[28px] bg-white p-6 text-center shadow-[0_6px_20px_rgba(27,58,107,0.06)]">
                <button type="button" @click="modalAvatar = true" aria-label="Tukar avatar" title="Tukar avatar"
                    class="group relative rounded-full focus:outline-none focus-visible:ring-4 focus-visible:ring-[#A78BFA]">
                    <AvatarNama :nama="user.name" :seed="seedAvatar" saiz="xl" class="ring-4 ring-[#eef3fb] dark:ring-white/10" />
                    <span class="absolute bottom-0 right-0 grid size-8 place-items-center rounded-full bg-[#4B2E91] text-white ring-4 ring-white dark:ring-[#1A1826] transition-transform group-hover:scale-110">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
                        </svg>
                    </span>
                </button>
                <PilihAvatar :buka="modalAvatar" :semasa="seedAvatar" @tutup="modalAvatar = false" />
                <p class="mt-4 text-[16px] font-semibold leading-tight tracking-[-0.02em]">{{ user.name }}</p>
                <p class="mt-1 text-[13px] tabular-nums text-[#5a6a85]">No. KP {{ user.no_ic }}</p>
                <span
                    class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-[#3a86ff] to-[#1a5fd6] px-3 py-1 text-[11px] font-bold uppercase tracking-[0.06em] text-white">
                    <font-awesome-icon icon="user" class="text-[9px]" /> {{ labelPeranan }}
                </span>
                <dl class="mt-5 w-full divide-y divide-[#eef2f8] text-left text-[13px]">
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-[#5a6a85]">Bahagian</dt>
                        <dd class="min-w-0 truncate text-right font-semibold">{{ user.bahagian?.kod_bahagian ?? '-' }}</dd>
                    </div>
                    <div v-if="user.aras" class="flex justify-between gap-4 py-2.5">
                        <dt class="text-[#5a6a85]">Aras</dt>
                        <dd class="font-semibold">{{ user.aras }}</dd>
                    </div>
                    <div v-if="user.aras && user.role === 'pegawai_keselamatan_aras'" class="flex justify-between gap-4 py-2.5">
                        <dt class="text-[#5a6a85]">Sayap</dt>
                        <dd class="font-semibold">{{ user.sayap ? (user.sayap === 'kiri' ? 'Kiri' : 'Kanan') : '-' }}</dd>
                    </div>
                    <div v-if="sejak" class="flex justify-between gap-4 py-2.5">
                        <dt class="text-[#5a6a85]">Ahli sejak</dt>
                        <dd class="font-semibold capitalize">{{ sejak }}</dd>
                    </div>
                </dl>
            </section>

            <form @submit.prevent="router.post('/logout')">
                <button
                    class="flex h-14 w-full items-center justify-center gap-2 rounded-[28px] bg-red-500 text-[15px] font-semibold text-white shadow-[0_6px_20px_rgba(27,58,107,0.06)] transition hover:bg-red-600 active:scale-[0.98]">
                    <font-awesome-icon icon="arrow-right-from-bracket" /> Log keluar
                </button>
            </form>
        </div>

        <!-- Lajur kanan: borang -->
        <div class="space-y-4">
            <form @submit.prevent="simpanProfil"
                class="rounded-[28px] bg-white px-6 pb-5 pt-5 shadow-[0_6px_20px_rgba(27,58,107,0.06)]">
                <div class="flex items-baseline justify-between">
                    <h2 class="text-[12px] font-semibold uppercase tracking-[0.08em] text-[#8a97ad]">Maklumat profil</h2>
                    <span v-if="profil.recentlySuccessful" class="text-[12px] font-semibold text-emerald-600">Disimpan</span>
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
                <div class="flex items-center justify-between gap-4 border-t border-[#eef2f8] py-3">
                    <span class="shrink-0 text-[14px]">Bahagian</span>
                    <span class="min-w-0 truncate text-right text-[13px] font-semibold">
                        {{ user.bahagian?.nama_bahagian ?? user.bahagian?.kod_bahagian ?? '-' }}
                    </span>
                </div>
                <button :disabled="profil.processing"
                    class="mt-2 h-11 w-full rounded-2xl bg-[#eef3fb] text-[14px] font-semibold text-[#1a5fd6] transition hover:bg-[#e2ebfa] active:scale-[0.98] disabled:opacity-50">
                    Simpan
                </button>
            </form>

            <form @submit.prevent="simpanKataLaluan"
                class="rounded-[28px] bg-white px-6 pb-5 pt-5 shadow-[0_6px_20px_rgba(27,58,107,0.06)]">
                <div class="flex items-baseline justify-between">
                    <h2 class="text-[12px] font-semibold uppercase tracking-[0.08em] text-[#8a97ad]">Tukar kata laluan</h2>
                    <span v-if="kataLaluan.recentlySuccessful" class="text-[12px] font-semibold text-emerald-600">Disimpan</span>
                </div>
                <template v-if="perluKataLaluanSemasa">
                    <label class="mt-3 flex items-center justify-between gap-4 border-b border-[#eef2f8] py-3">
                        <span class="shrink-0 text-[14px]">Semasa</span>
                        <input v-model="kataLaluan.current_password" :type="tunjuk.semasa ? 'text' : 'password'" autocomplete="current-password"
                            placeholder="••••••"
                            class="min-w-0 flex-1 border-0 bg-transparent p-0 text-right text-[15px] font-semibold placeholder:text-[#c3cbd8] focus:ring-0">
                        <ButangMata :tunjuk="tunjuk.semasa" @togol="tunjuk.semasa = !tunjuk.semasa" />
                    </label>
                    <p v-if="kataLaluan.errors.current_password" class="mt-1 text-right text-[11px] text-red-600">{{ kataLaluan.errors.current_password }}</p>
                </template>
                <label class="flex items-center justify-between gap-4 border-b border-[#eef2f8] py-3" :class="!perluKataLaluanSemasa && 'mt-3'">
                    <span class="shrink-0 text-[14px]">Baharu</span>
                    <input v-model="kataLaluan.password" :type="tunjuk.baharu ? 'text' : 'password'" autocomplete="new-password" placeholder="••••••"
                        class="min-w-0 flex-1 border-0 bg-transparent p-0 text-right text-[15px] font-semibold placeholder:text-[#c3cbd8] focus:ring-0">
                    <ButangMata :tunjuk="tunjuk.baharu" @togol="tunjuk.baharu = !tunjuk.baharu" />
                </label>
                <p v-if="kataLaluan.errors.password" class="mt-1 text-right text-[11px] text-red-600">{{ kataLaluan.errors.password }}</p>
                <label class="flex items-center justify-between gap-4 py-3">
                    <span class="shrink-0 text-[14px]">Sahkan</span>
                    <input v-model="kataLaluan.password_confirmation" :type="tunjuk.sahkan ? 'text' : 'password'" autocomplete="new-password"
                        placeholder="••••••"
                        class="min-w-0 flex-1 border-0 bg-transparent p-0 text-right text-[15px] font-semibold placeholder:text-[#c3cbd8] focus:ring-0">
                    <ButangMata :tunjuk="tunjuk.sahkan" @togol="tunjuk.sahkan = !tunjuk.sahkan" />
                </label>
                <button :disabled="kataLaluan.processing"
                    class="mt-2 h-11 w-full rounded-2xl bg-[#eef3fb] text-[14px] font-semibold text-[#1a5fd6] transition hover:bg-[#e2ebfa] active:scale-[0.98] disabled:opacity-50">
                    Simpan
                </button>
            </form>
        </div>
    </div>
</template>
