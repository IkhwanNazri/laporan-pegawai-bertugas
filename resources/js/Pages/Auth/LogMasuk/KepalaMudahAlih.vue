<script setup>
// Kepala untuk mobile sahaja (hero disembunyikan di skrin kecil)
defineProps({
    logoUrl: { type: String, required: true },
})
</script>

<template>
    <div class="lg:hidden flex flex-col items-center text-center mb-6 text-white">
        <div class="flex items-center gap-2.5">
            <img :src="logoUrl" alt="Jata Negara" class="h-10 w-auto drop-shadow-md">
            <p class="slide-in text-sm font-semibold leading-tight text-left">
                Kementerian<br>Perpaduan Negara
            </p>
        </div>
        <h1
            class="mt-3 flex flex-wrap justify-center gap-x-2 text-2xl font-extrabold tracking-tight drop-shadow-[0_2px_10px_rgba(0,0,0,0.35)]">
            <span class="slide-in delay-1 inline-block">Laporan</span>
            <span class="slide-in delay-2 inline-block">Pegawai</span>
            <span class="slide-in delay-3 inline-block">Bertugas</span>
        </h1>
        <span class="mt-2 block h-[4px] w-14 rounded-full bg-[#f5b70a]"></span>
    </div>
</template>
