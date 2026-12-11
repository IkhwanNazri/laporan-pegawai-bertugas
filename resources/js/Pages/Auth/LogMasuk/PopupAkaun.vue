<script setup>
// Popup aktifkan akaun / lupa kata laluan, dan mesej "semak e-mel" selepas dihantar
import { useLogMasuk } from './useLogMasuk'

const { popup, inputPopup, tutupPopup, hantarPermintaan } = useLogMasuk()
</script>

<template>
    <div v-if="popup.buka" class="fixed inset-0 z-50 flex items-center justify-center px-4" role="dialog"
        aria-modal="true" aria-labelledby="tajuk-popup">
        <div class="absolute inset-0 bg-black/50" @click="tutupPopup"></div>
        <div class="relative w-full max-w-md rounded-3xl bg-white p-6 sm:p-8 shadow-2xl">
            <button type="button" @click="tutupPopup" class="absolute right-4 top-4 p-1 text-slate-400 hover:text-slate-700"
                aria-label="Tutup">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>

            <!-- Hasil: kata laluan / pautan sudah dihantar -->
            <div v-if="popup.mod === 'dihantar'" class="flex flex-col items-center text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-green-100 text-green-600">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 6h16v12H4z" />
                        <path d="M4 7l8 6 8-6" />
                    </svg>
                </span>
                <h3 id="tajuk-popup" class="mt-4 text-xl font-bold text-[#2a0a5e]">Semak e-mel anda</h3>
                <p v-if="popup.hasil?.jenis === 'kata_laluan'" class="mt-2 text-sm text-slate-600">
                    Kata laluan telah dihantar ke <strong class="text-slate-900">{{ popup.hasil.emel }}</strong>.
                    Salin kata laluan itu dan tampal di ruang <strong>Kata Laluan</strong> untuk log masuk.
                </p>
                <p v-else class="mt-2 text-sm text-slate-600">
                    Pautan untuk menetapkan kata laluan baharu telah dihantar ke <strong class="text-slate-900">{{
                        popup.hasil?.emel }}</strong>
                    (sah {{ popup.hasil?.minit }} minit). Kata laluan semasa anda masih boleh digunakan.
                </p>
                <p v-if="popup.hasil?.jenis === 'kata_laluan'" class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-xs text-amber-800">
                    Kata laluan ini sah {{ popup.hasil.hari }} hari. Sila tukar kepada kata laluan anda sendiri di halaman
                    Profil selepas log masuk.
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
                    <template v-if="popup.mod === 'aktifkan'">Akaun anda belum diaktifkan. Kata laluan akan dijana dan
                        dihantar ke e-mel rasmi anda.</template>
                    <template v-else>Masukkan No. Kad Pengenalan. Pautan untuk menetapkan kata laluan baharu akan dihantar
                        ke e-mel rasmi anda.</template>
                </p>
                <form @submit.prevent="hantarPermintaan" class="mt-5">
                    <label for="no_ic_popup" class="block text-sm font-bold text-[#2a0a5e]">No Kad Pengenalan</label>
                    <input id="no_ic_popup" ref="inputPopup" v-model="popup.no_ic" type="text" maxlength="14"
                        inputmode="numeric" required placeholder="Contoh: 900101101234" class="field mt-2 px-4">
                    <p v-if="popup.ralat" class="mt-2 text-sm text-red-600">{{ popup.ralat }}</p>
                    <button type="submit" :disabled="popup.memproses"
                        class="mt-5 w-full flex items-center justify-center gap-2 py-3 rounded-full bg-gradient-to-r from-blue-600 to-violet-800 text-white font-bold hover:brightness-110 disabled:opacity-70 disabled:cursor-wait">
                        <svg v-if="popup.memproses" class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3" />
                            <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                        </svg>
                        {{ popup.memproses ? 'Menghantar...' : (popup.mod === 'aktifkan' ? 'Aktifkan & hantar kata laluan'
                            : 'Hantar pautan ke e-mel') }}
                    </button>
                </form>
            </template>
        </div>
    </div>
</template>
