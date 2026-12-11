<script setup>
/**
 * Loading animasi folder KPN: HANYA untuk pindah halaman melalui sidebar.
 * (Log masuk guna LoadingLogo terus dalam Login.vue.)
 * Lawatan lain (borang, padam, butang biasa) berjalan seperti biasa tanpa loading.
 * LoadingLogo sendiri menunggu logo masuk ke folder sebelum ditutup.
 */
import { onBeforeUnmount, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import LoadingLogo from '../Auth/LoadingLogo.vue'
import { ambilTandaSidebar } from '../../composables/useLoadingSidebar.js'

const papar = ref(false)
let lawatanSidebar = false

const nyahMula = router.on('start', (e) => {
    const visit = e.detail.visit
    if (visit.prefetch || visit.async) return
    if (!ambilTandaSidebar()) return
    lawatanSidebar = true
    papar.value = true
})

const nyahTamat = router.on('finish', (e) => {
    const visit = e.detail.visit
    if (!lawatanSidebar || visit.prefetch || visit.async) return
    lawatanSidebar = false
    papar.value = false
})

onBeforeUnmount(() => {
    nyahMula()
    nyahTamat()
})
</script>

<template>
    <LoadingLogo :show="papar" mod="lapis" />
</template>
