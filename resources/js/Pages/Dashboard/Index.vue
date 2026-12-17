<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useIsMobile } from '../../composables/useIsMobile.js'
import AppLayout from '../../Layouts/AppLayout.vue'
import UserMobile from './UserMobile.vue'
import PapanPemuka from './Papan/PapanPemuka.vue'

// Data dihantar ikut role oleh DashboardController
const props = defineProps({
    papan: { type: Object, required: true }, // papan pemuka desktop (App\Services\PapanPemuka)
    jaduals: { type: Array, default: () => [] }, // paparan mobile Pegawai Bertugas
    susunan: { type: Object, default: null }, // susunan kad pilihan pengguna
    kadSendiri: { type: Array, default: () => [] }, // kad tersuai (Tetapan) PKA & Admin
    kadDipadam: { type: Array, default: () => [] }, // kad tersuai yang dipadam (soft delete)
})

const user = computed(() => usePage().props.auth?.user)

// Pegawai Bertugas di telefon dapat paparan mobile penuh (tanpa sidebar/header desktop).
const isMobile = useIsMobile()
const paparanMobile = computed(() => user.value?.role === 'pegawai_bertugas' && isMobile.value)
</script>

<template>
    <UserMobile v-if="paparanMobile" :user="user" :jaduals="jaduals" />

    <AppLayout v-else>
        <PapanPemuka :papan="papan" :user="user" :susunan="susunan" :kad-sendiri="kadSendiri" :kad-dipadam="kadDipadam" />
    </AppLayout>
</template>
