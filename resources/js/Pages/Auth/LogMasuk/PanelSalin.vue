<script setup>
// Panel salin kata laluan sementara (dari ikon salin dalam e-mel pengaktifan)
import { useLogMasuk } from './useLogMasuk'

const { props, disalin, salinGagal, salinKataLaluan } = useLogMasuk()
</script>

<template>
    <div>
        <h2 class="text-2xl font-bold text-black">Kata laluan sementara</h2>
        <span class="text-sm font-light text-slate-500">Salin kata laluan anda untuk log masuk.</span>

        <div class="mt-7 flex items-center gap-2 rounded-2xl border border-dashed border-[#4a2a7a]/40 bg-[#f6f2fd] p-2 pl-5">
            <span class="flex-1 select-all break-all font-mono text-2xl font-bold tracking-wider text-[#2a0a5e]">{{
                props.kataLaluanSalin }}</span>
            <button type="button" @click="salinKataLaluan" :aria-label="disalin ? 'Disalin' : 'Salin kata laluan'"
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-white transition active:scale-90"
                :class="disalin ? 'bg-green-600' : 'bg-gradient-to-r from-blue-600 to-violet-800'">
                <svg v-if="!disalin" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="9" y="9" width="12" height="12" rx="2" />
                    <path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1" />
                </svg>
                <svg v-else class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 13l4 4L19 7" />
                </svg>
            </button>
        </div>
        <p class="mt-3 h-5 text-sm" aria-live="polite">
            <span v-if="disalin" class="font-semibold text-green-700">Disalin. Membuka halaman log masuk...</span>
            <span v-else-if="salinGagal" class="text-red-600">Tidak dapat menyalin. Tekan lama pada kata laluan untuk
                salin.</span>
        </p>
    </div>
</template>
