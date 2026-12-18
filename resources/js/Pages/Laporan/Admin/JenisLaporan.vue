<script setup>
/**
 * Laporan (Admin/Superadmin): pilih jenis laporan dahulu, baru masuk (gaya Pilihan.vue).
 *  - Laporan Penuh: semua laporan dalam sistem, semua aras
 *  - Laporan Pematuhan Jadual: tempoh dari/hingga, muat turun PDF atau Excel
 */
import AppLayout from '../../../Layouts/AppLayout.vue'
import KadSeksyen from '../../Pengurusan/KadSeksyen.vue'
import CountUp from '../../Components/VueBits/CountUp.vue'

defineProps({
    ringkasan: { type: Object, required: true }, // { laporan, selesai, jadual }
})
</script>

<template>
    <AppLayout title="Jenis Laporan">
        <div class="mx-auto w-full max-w-6xl pt-2 pb-12 text-[#1E1B3A] dark:text-[#EEEBFA]">
            <header class="px-1">
                <h1 class="text-[30px] font-semibold tracking-[-0.02em]">Jenis Laporan</h1>
                <p class="mt-1 text-[14px] text-[#6B6680] dark:text-[#8F8AA8]">
                    Pilih jenis laporan yang ingin dilihat atau dimuat turun.
                </p>
            </header>

            <nav class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Jenis laporan">
                <KadSeksyen cahaya warna="ungu" label="Jenis laporan" tajuk="Laporan Penuh" tunda="60ms"
                    huraian="Semua laporan pegawai bertugas dalam sistem, semua aras."
                    pautan="Buka laporan penuh" href="/pka/laporan">
                    <template #pratonton>
                        <div class="space-y-2.5">
                            <div class="flex items-baseline justify-between">
                                <span class="text-[11px] font-semibold uppercase tracking-wide text-[#7A3FD1]">Laporan</span>
                                <span class="text-[22px] font-semibold tabular-nums text-[#1C1A22]"><CountUp :ke="ringkasan.laporan" :tunda="200" /></span>
                            </div>
                            <div v-for="(l, i) in [80, 60, 40]" :key="i" class="flex items-center gap-3">
                                <span class="size-4 flex-none rounded bg-[#EDE7FB]"></span>
                                <span class="h-2 rounded-full" :class="i === 0 ? 'bg-[#7A3FD1]' : i === 1 ? 'bg-[#A78BFA]' : 'bg-[#C4B5FD]'" :style="{ width: l + '%' }"></span>
                            </div>
                            <p class="text-[11px] text-[#9A95A3]">{{ ringkasan.selesai }} selesai</p>
                        </div>
                    </template>
                </KadSeksyen>

                <KadSeksyen cahaya warna="oren" label="Jenis laporan" tajuk="Laporan Pematuhan Jadual" tunda="120ms"
                    huraian="Pematuhan jadual ikut tempoh dan bahagian. Muat turun PDF atau Excel."
                    pautan="Buka pematuhan" href="/muat-turun-laporan">
                    <template #pratonton>
                        <div class="space-y-2.5">
                            <div class="flex items-baseline justify-between">
                                <span class="text-[11px] font-semibold uppercase tracking-wide text-[#EA580C]">Jadual</span>
                                <span class="text-[22px] font-semibold tabular-nums text-[#1C1A22]"><CountUp :ke="ringkasan.jadual" :tunda="260" /></span>
                            </div>
                            <div class="flex items-center gap-2 text-[10px] font-semibold text-[#9A3A08]">
                                <span class="rounded-md bg-[#FFF3E8] px-2 py-1">Dari</span>
                                <span class="h-px flex-1 bg-[#EA580C]/40"></span>
                                <span class="rounded-md bg-[#FFF3E8] px-2 py-1">Hingga</span>
                            </div>
                            <div class="flex gap-2">
                                <span class="rounded-full bg-[#EA580C] px-2.5 py-0.5 text-[10px] font-semibold text-white">PDF</span>
                                <span class="rounded-full bg-[#FFF3E8] px-2.5 py-0.5 text-[10px] font-semibold text-[#9A3A08]">Excel</span>
                            </div>
                        </div>
                    </template>
                </KadSeksyen>
            </nav>
        </div>
    </AppLayout>
</template>
