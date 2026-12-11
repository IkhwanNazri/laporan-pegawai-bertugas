<script setup>
// Hero kiri (desktop sahaja): logo, nama kementerian & tajuk sistem
defineProps({
    logoUrl: { type: String, required: true },
})
</script>

<template>
    <section class="hidden lg:flex flex-col lg:self-start lg:-mt-[6vh]">
        <!-- Logo + nama kementerian -->
        <div class="flex items-center gap-4 mb-8">
            <img :src="logoUrl" alt="Jata Negara" class="h-16 xl:h-20 w-auto drop-shadow-md">
            <span class="bg-white  text-white py-4 ">.</span>
            <p class="slide-in text-xl xl:text-2xl font-bold text-white leading-tight"
                style="font-family: 'OpenSauceOne', sans-serif;">
                Kementerian<br>Perpaduan Negara
            </p>
        </div>

        <div class="relative pl-7 space-x-3 gap-3">
            <span class="absolute left-0 top-1 bottom-1 w-[5px] rounded-full bg-[#f5b70a]"></span>
            <p class="slide-in delay-1 text-3xl xl:text-4xl font-bold  text-white"
                style="font-family: 'OpenSauceOne', sans-serif;">Sistem</p>
            <h1 class="slide-in delay-2 text-6xl xl:text-7xl font-extrabold leading-none tracking-tight mt-1 text-white drop-shadow-[0_4px_18px_rgba(0,0,0,0.35)]"
                style="font-family: 'Poppins', sans-serif;">
                PEGAWAI</h1>
            <p class="slide-in delay-3 text-2xl xl:text-3xl font-bold tracking-[0.3em] mt-2 text-white">
                BERTUGAS</p>
        </div>

        <p class="mt-6 pl-7 text-lg xl:text-xl font-medium text-white/90 leading-snug">
            Laporan Pegawai Bertugas
        </p>
        <span class="mt-5 ml-7 block h-[5px] w-20 rounded-full bg-[#f5b70a]"></span>
    </section>
</template>
