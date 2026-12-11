<script setup>
// Penunjuk langkah A / B dengan pentas ilustrasi mini
import IkonSemak from './IkonSemak.vue'
import { useBorangJadual } from './useBorangJadual'

const { senaraiLangkah, langkah, keLangkah, langkahA, tarikhPentas } = useBorangJadual()
</script>

<template>
    <nav class="segmen-langkah" aria-label="Langkah borang">
        <span class="sl-thumb" :style="{ transform: `translateX(${langkah === 'A' ? 0 : 100}%)` }"
            aria-hidden="true"></span>
        <button v-for="(l, i) in senaraiLangkah" :key="l.kunci" type="button" @click="keLangkah(l.kunci)"
            :class="['sl-item', { aktif: langkah === l.kunci, siap: l.siap }]"
            :aria-current="langkah === l.kunci ? 'step' : undefined">
            <span class="sl-pentas" aria-hidden="true">
                <span class="sl-helai-belakang"></span>
                <!-- Langkah 1: pil nama mini -->
                <span v-if="l.kunci === 'A'" class="sl-depan">
                    <span v-for="(w, n) in [26, 18, 22]" :key="n" class="sl-pil"
                        :class="{ isi: n === 0 && langkahA }" :style="{ '--n': n }">
                        <span class="sl-pil-titik"></span>
                        <span class="sl-pil-bar" :style="{ width: `${w}px` }"></span>
                    </span>
                </span>
                <!-- Langkah 2: blok tarikh mini (ikut tarikh dipilih) -->
                <span v-else class="sl-depan sl-tarikh">
                    <Transition name="pudar" mode="out-in">
                        <span :key="tarikhPentas?.hb ?? 'kosong'" class="block">
                            <span class="sl-hari">{{ tarikhPentas?.hari ?? 'Hari' }}</span>
                            <span class="sl-hb">{{ tarikhPentas?.hb ?? '—' }}</span>
                        </span>
                    </Transition>
                </span>
                <span class="sl-semak"><IkonSemak /></span>
            </span>
            <span class="min-w-0 flex-1">
                <span class="sl-label"><span class="sl-titik"></span>Langkah {{ i + 1 }}<span class="sr-only">{{
                    l.siap ? ', lengkap' : '' }}</span></span>
                <span class="sl-tajuk">{{ l.tajuk }}</span>
                <Transition name="pudar" mode="out-in">
                    <span :key="l.ringkas" class="sl-ringkas">{{ l.ringkas }}</span>
                </Transition>
            </span>
            <svg class="sl-panah" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                    :d="l.kunci === 'A' ? 'M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18' : 'M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3'" />
            </svg>
        </button>
    </nav>
</template>
