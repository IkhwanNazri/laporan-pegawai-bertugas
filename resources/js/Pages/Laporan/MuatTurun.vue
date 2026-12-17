<script setup>
// Halaman Laporan Admin/Superadmin: muat turun laporan (PKA & PPKJ guna section yang sama dalam halaman laporan masing-masing)
import AppLayout from '../../Layouts/AppLayout.vue'
import PanelMuatTurun from './Komponen/PanelMuatTurun.vue'

defineProps({
    bahagians: { type: Array, default: () => [] },
    lalai: { type: Object, required: true },
})
</script>

<template>
    <AppLayout title="Laporan">
        <PanelMuatTurun :bahagians="bahagians" :lalai="lalai" />
    </AppLayout>
</template>
