<script setup>
// Borang log masuk: No. KP (dengan semakan status akaun), kata laluan, ingat saya
import { ref } from 'vue'
import { useLogMasuk } from './useLogMasuk'

const { form, submit, inputKataLaluan, semakan, semakAkaun, popup, bukaPopup } = useLogMasuk()
const showPassword = ref(false)
const akaunDijumpai = () => semakan.status === 'aktif' || semakan.status === 'menunggu'
</script>

<template>
    <div>
        <div>
            <h2 class="text-2xl font-bold text-black slide-in delay-3">Log Masuk</h2>
        </div>
        <div>
            <span class="text-sm font-light text-slate-500 slide-in delay-4">Masukkan No. Kad Pengenalan dan kata laluan
                anda.</span>
        </div>

        <form @submit.prevent="submit" class="mt-7">
            <label for="no_ic" class="block text-[15px] font-bold text-[#2a0a5e]">No Kad Pengenalan</label>
            <div class="relative mt-2">
                <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-[#4a2a7a]" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21a8 8 0 0 1 16 0" />
                </svg>
                <input id="no_ic" v-model="form.no_ic" type="text" maxlength="14" inputmode="numeric"
                    autocomplete="username" required autofocus @blur="semakAkaun" placeholder="Contoh: 900101101234"
                    class="field pl-12 pr-12">
                <!-- Status semakan akaun -->
                <span class="absolute right-4 top-1/2 -translate-y-1/2" aria-live="polite">
                    <svg v-if="semakan.memproses" class="w-5 h-5 animate-spin text-[#5b21b6]" viewBox="0 0 24 24"
                        fill="none" aria-label="Menyemak akaun">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
                        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                    </svg>
                    <svg v-else-if="akaunDijumpai()" class="w-5 h-5 text-green-600" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.5" aria-label="Akaun dijumpai">
                        <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
            </div>
            <p v-if="form.errors.no_ic" class="mt-2 text-sm text-red-600">{{ form.errors.no_ic }}</p>
            <p v-else-if="semakan.mesej" class="mt-2 text-sm text-red-600">{{ semakan.mesej }}</p>
            <p v-else-if="semakan.status === 'menunggu'" class="mt-2 text-sm text-slate-600">
                Kata laluan telah dihantar ke e-mel anda.
                <button type="button" @click="bukaPopup('aktifkan')"
                    class="font-semibold text-[#5b21b6] hover:underline">Hantar semula</button>
            </p>
            <p v-else-if="semakan.status === 'belum_aktif' && !popup.buka" class="mt-2 text-sm text-slate-600">
                Akaun belum diaktifkan.
                <button type="button" @click="bukaPopup('aktifkan')"
                    class="font-semibold text-[#5b21b6] hover:underline">Aktifkan sekarang</button>
            </p>

            <label for="password" class="mt-5 block text-[15px] font-bold text-[#2a0a5e]">Kata Laluan</label>
            <div class="relative mt-2">
                <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-[#4a2a7a]" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="11" width="16" height="10" rx="2" />
                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                </svg>
                <input id="password" ref="inputKataLaluan" v-model="form.password"
                    :type="showPassword ? 'text' : 'password'" autocomplete="current-password" required
                    placeholder="Kata laluan" class="field pl-12 pr-12">
                <button type="button" @click="showPassword = !showPassword"
                    class="absolute right-3 top-1/2 -translate-y-1/2 p-1 rounded-md text-[#4a2a7a]/70 hover:text-[#2a0a5e] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#5b21b6]"
                    :aria-label="showPassword ? 'Sembunyikan kata laluan' : 'Tunjukkan kata laluan'">
                    <svg v-if="!showPassword" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg v-else class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path
                            d="M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M9.9 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6" />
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
                <svg v-if="form.processing" class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none">
                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3" />
                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                </svg>
                <svg v-else class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" stroke-linejoin="round">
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
</template>
