<script setup>
// Halaman Laporan Admin/Superadmin: muat turun laporan (PKA & PPKJ guna section yang sama dalam halaman laporan masing-masing)
import AppLayout from '../../Layouts/AppLayout.vue'
import { Link } from '@inertiajs/vue3'
import PanelMuatTurun from './Komponen/PanelMuatTurun.vue'

defineProps({
    bahagians: { type: Array, default: () => [] },
    lalai: { type: Object, required: true },
})
</script>

<template>
    <AppLayout title="Laporan Pematuhan Jadual">
        <div class="mb-4 flex items-center gap-3 px-1">
            <Link href="/laporan-admin"
                class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1.5 text-[13px] font-semibold text-[#7A3FD1] shadow-sm ring-1 ring-black/5 transition active:scale-95">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
                Jenis laporan
            </Link>
            <h1 class="text-[22px] font-semibold tracking-[-0.02em]">Laporan Pematuhan Jadual</h1>
        </div>
        <PanelMuatTurun :bahagians="bahagians" :lalai="lalai" papar="pematuhan" />
    </AppLayout>
</template>
