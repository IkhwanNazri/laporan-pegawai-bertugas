<script setup>
// Satu pil pegawai yang boleh dipilih (hasil carian / senarai bahagian)
import IkonSemak from './IkonSemak.vue'
import { namaPendek } from './utiliti'
import { useBorangJadual } from './useBorangJadual'

defineProps({
    pegawai: { type: Object, required: true },
    indeks: { type: Number, default: 0 },
    tajuk: { type: String, default: '' },
})

const { form, carianAktif, namaBahagian, pilihPegawai, intaiPegawaiMasuk, intaiPegawaiKeluar } = useBorangJadual()
</script>

<template>
    <button type="button" role="radio" :aria-checked="form.pegawai_nokp === pegawai.nokp"
        :class="['cip-pegawai tekan masuk-baris', { dipilih: form.pegawai_nokp === pegawai.nokp }]"
        :style="{ '--k': Math.min(indeks, 16) }" :title="tajuk" @click="pilihPegawai(pegawai)"
        @pointerenter="intaiPegawaiMasuk($event, pegawai)" @pointerleave="intaiPegawaiKeluar">
        <span class="cip-tanda" aria-hidden="true"><IkonSemak /></span>
        <span class="cip-nama">{{ namaPendek(pegawai.name) }}</span>
        <span class="cip-gred">{{ carianAktif ? namaBahagian(pegawai.bahagian_id) : pegawai.gred }}</span>
        <span v-if="!pegawai.email" class="titik bg-[#B42318]" aria-label="Tiada e-mel"></span>
    </button>
</template>
