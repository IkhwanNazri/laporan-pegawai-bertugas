<script setup>
// Latar: langit cerah, foto Blok F9 di kiri bawah pudar ke langit, zarah & gelombang jenama
import BrandWaves from '../BrandWaves.vue'
import ParticleWave from '../ParticleWave.vue'

const photoUrl = '/asset/f9-bg.jpg'
</script>

<template>
    <div class="bg-sky fixed inset-0" aria-hidden="true"></div>
    <div class="bg-photo-wrap fixed left-0 bottom-0 overflow-hidden" aria-hidden="true">
        <img :src="photoUrl" alt="" class="bg-photo absolute inset-0 w-full h-full object-cover">
    </div>
    <div class="bg-haze fixed inset-0" aria-hidden="true"></div>
    <div class="bg-dim fixed inset-0" aria-hidden="true"></div>
    <ParticleWave />

    <BrandWaves />
</template>
