<script setup>
/**
 * Modal pilih avatar ikon. Pengguna pilih daripada 12 ikon, boleh jana set baharu.
 * Hanya seed teks dihantar ke server (tiada muat naik fail).
 */
import { ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AvatarNama from '../Components/AvatarNama.vue'

const props = defineProps({
    buka: { type: Boolean, default: false },
    semasa: { type: String, default: '' }, // seed avatar semasa
})
const emit = defineEmits(['tutup'])

const JUMLAH = 12
const seedRawak = () => Math.random().toString(36).slice(2, 12)
const janaSet = () => Array.from({ length: JUMLAH }, seedRawak)

const pilihan = ref([])
const borang = useForm({ avatar: '' })

// Setiap kali modal dibuka: avatar semasa di depan, selebihnya rawak
watch(() => props.buka, (b) => {
    if (!b) return
    borang.clearErrors()
    borang.avatar = props.semasa
    pilihan.value = [props.semasa, ...janaSet().slice(1)]
}, { immediate: true })

const rawakLagi = () => {
    // Kekalkan pilihan yang sedang dipilih, tukar yang lain
    pilihan.value = [borang.avatar, ...janaSet().slice(1)]
}

const simpan = () => borang.patch('/profile/avatar', {
    preserveScroll: true,
    onSuccess: () => emit('tutup'),
})
</script>

<template>
    <div v-if="buka" class="fixed inset-0 z-[60] flex items-center justify-center px-4" role="dialog" aria-modal="true"
        aria-labelledby="tajuk-pilih-avatar" @keydown.esc="emit('tutup')">
        <div class="absolute inset-0 bg-black/50" @click="emit('tutup')"></div>

        <div class="relative w-full max-w-md rounded-[28px] bg-white dark:bg-[#1A1826] p-6 shadow-2xl ring-1 ring-black/5 dark:ring-white/[.06]">
            <h2 id="tajuk-pilih-avatar" class="text-[17px] font-semibold text-[#1E1B3A] dark:text-[#EEEBFA]">Pilih avatar</h2>
            <p class="mt-1 text-[13px] text-[#6B6680] dark:text-[#8F8AA8]">Klik ikon yang anda suka, kemudian simpan.</p>

            <div class="mt-5 grid grid-cols-4 gap-3">
                <button v-for="s in pilihan" :key="s" type="button" @click="borang.avatar = s"
                    :aria-pressed="borang.avatar === s" :aria-label="`Pilih avatar ${s}`"
                    :class="borang.avatar === s
                        ? 'ring-[3px] ring-[#7C3AED] scale-105'
                        : 'ring-1 ring-transparent hover:ring-[#C4B5FD] hover:scale-105'"
                    class="grid place-items-center rounded-full p-0.5 transition-transform duration-150 focus:outline-none focus-visible:ring-[3px] focus-visible:ring-[#A78BFA]">
                    <AvatarNama :seed="s" saiz="lg" />
                </button>
            </div>

            <p v-if="borang.errors.avatar" class="mt-3 text-[12px] text-red-600">{{ borang.errors.avatar }}</p>

            <div class="mt-6 flex items-center justify-between gap-3">
                <button type="button" @click="rawakLagi"
                    class="inline-flex items-center gap-2 rounded-full px-4 py-2.5 text-[13px] font-medium text-[#4B2E91] dark:text-[#C4B5FD] ring-1 ring-[#E1DBF2] dark:ring-white/10 hover:bg-[#F7F4FE] dark:hover:bg-white/5">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-3-6.7L21 8" /><path d="M21 3v5h-5" />
                    </svg>
                    Rawak lagi
                </button>
                <div class="flex gap-2">
                    <button type="button" @click="emit('tutup')"
                        class="rounded-full px-4 py-2.5 text-[13px] font-medium text-[#6B6680] dark:text-[#C9C4DE] hover:bg-gray-100 dark:hover:bg-white/5">Batal</button>
                    <button type="button" @click="simpan" :disabled="borang.processing || borang.avatar === semasa"
                        class="rounded-full bg-[#4B2E91] px-5 py-2.5 text-[13px] font-semibold text-white hover:bg-[#5B21B6] disabled:opacity-50">Simpan</button>
                </div>
            </div>
        </div>
    </div>
</template>
