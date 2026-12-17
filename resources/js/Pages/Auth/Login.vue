<script setup>
/**
 * Halaman log masuk.
 * State & logik: LogMasuk/useLogMasuk.js. Gaya: LogMasuk/log-masuk.css.
 */
import { Head } from '@inertiajs/vue3'
import LoadingGlobal from '../Components/LoadingGlobal.vue'
import BorangLogMasuk from './LogMasuk/BorangLogMasuk.vue'
import HeroLogMasuk from './LogMasuk/HeroLogMasuk.vue'
import KepalaMudahAlih from './LogMasuk/KepalaMudahAlih.vue'
import LatarLogMasuk from './LogMasuk/LatarLogMasuk.vue'
import PanelSalin from './LogMasuk/PanelSalin.vue'
import PopupAkaun from './LogMasuk/PopupAkaun.vue'
import { sediakanLogMasuk } from './LogMasuk/useLogMasuk'
import './LogMasuk/log-masuk.css'

const props = defineProps({
    status: { type: String, default: null },
    statusRalat: { type: String, default: null },
    noIcAwal: { type: String, default: null },        // dari ikon salin dalam e-mel pengaktifan
    kataLaluanSalin: { type: String, default: null }, // kata laluan sementara untuk panel salin
})

const logoUrl = '/asset/logo.PNG'
const tahun = new Date().getFullYear()
const { loggingIn, paparSalin } = sediakanLogMasuk(props)
</script>

<template>

    <Head title="Log Masuk" />

    <div class="login-page relative min-h-screen overflow-hidden text-gray-900">
        <LatarLogMasuk />
        <LoadingGlobal :show="loggingIn" />

        <main class="relative z-10 min-h-screen w-full flex items-center justify-center px-4 py-10 lg:px-12">
            <div class="w-full max-w-7xl grid lg:grid-cols-2 gap-10 lg:gap-16 items-center">
                <HeroLogMasuk :logo-url="logoUrl" />

                <!-- ============ KAD LOG MASUK ============ -->
                <section class="w-full max-w-xl mx-auto lg:ml-auto">
                    <KepalaMudahAlih :logo-url="logoUrl" />

                    <div class="rounded-[2rem] shadow-[0_30px_80px_-24px_rgba(59,10,122,0.45)]">
                        <div class="rounded-[2rem] bg-white/95 px-6 py-8 sm:px-12 sm:py-10">
                            <p v-if="status" class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ status }}</p>
                            <p v-if="statusRalat" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700">{{ statusRalat }}</p>

                            <Transition name="slaid" mode="out-in">
                                <PanelSalin v-if="paparSalin" key="salin" />
                                <BorangLogMasuk v-else key="login" />
                            </Transition>
                        </div>
                    </div>

                    <p class="mt-4 text-center text-sm text-white/70">&copy; {{ tahun }} Kementerian Perpaduan Negara</p>
                </section>
            </div>
        </main>

        <PopupAkaun />
    </div>
</template>
