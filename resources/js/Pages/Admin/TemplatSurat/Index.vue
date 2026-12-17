<script setup>
/**
 * Halaman templat surat lantikan untuk PPKJ (/ppkj/templat-surat).
 * Admin & Superadmin melihat seksyen Surat Lantikan dalam Pengurusan.
 */
import AppLayout from '../../../Layouts/AppLayout.vue'
import KandunganSurat from '../../Pengurusan/Surat/KandunganSurat.vue'

defineProps({
    templats: Array,
    tapis: Object,
    bilJenis: Object,
    asas: { type: String, default: '/ppkj/templat-surat' },
    ppkj: { type: Boolean, default: false },
    pkaDilantik: { type: Array, default: null },
})
</script>

<template>
    <AppLayout :title="ppkj ? 'Templat Surat Lantikan PKA' : 'Surat Lantikan'">
        <KandunganSurat v-bind="$props" />
    </AppLayout>
</template>
