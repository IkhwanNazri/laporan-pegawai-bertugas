<script setup>
// Bar tindakan melekat di bawah borang: status e-mel, Batal/Kembali, Seterusnya/Simpan
import { Link } from '@inertiajs/vue3'
import { useBorangJadual } from './useBorangJadual'

const { isEdit, form, langkah, langkahA, keLangkah } = useBorangJadual()
</script>

<template>
    <div class="bar-tindakan masuk" style="--tunda: 280ms">
        <p class="flex min-w-0 items-center gap-2 text-[13px] text-[#6B6675] dark:text-[#8F8AA8]">
            <template v-if="isEdit">
                <span class="titik" :class="form.hantar_emel ? 'bg-[#1F7A4D]' : 'bg-[#9A95A3]'"></span>
                <span class="truncate">{{ form.hantar_emel ? 'E-mel kemas kini akan dihantar' : 'Tiada e-mel dihantar'
                    }}</span>
            </template>
            <template v-else>
                <span class="titik bg-[#1F7A4D]"></span>
                <span class="truncate">E-mel makluman akan dihantar kepada pegawai</span>
            </template>
        </p>
        <div class="ml-auto flex shrink-0 items-center gap-1.5">
            <Link v-if="langkah === 'A'" href="/pka/jadual" class="butang butang-batal tekan">Batal</Link>
            <button v-else type="button" class="butang butang-batal tekan" @click="keLangkah('A')">
                <svg class="anak-panah-balik size-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                    stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Kembali
            </button>
            <button v-if="langkah === 'A'" type="button" :disabled="!langkahA" class="butang butang-utama tekan"
                @click="keLangkah('B')">
                <span>Seterusnya</span>
                <svg class="anak-panah size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </button>
            <button v-else type="submit" :disabled="form.processing || !form.pegawai_nokp"
                class="butang butang-utama tekan">
                <span>{{ form.processing ? 'Menyimpan…' : isEdit ? 'Kemas kini jadual' : 'Simpan jadual' }}</span>
                <svg v-if="!form.processing" class="anak-panah size-4" fill="none" viewBox="0 0 24 24"
                    stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
            </button>
        </div>
    </div>
</template>
