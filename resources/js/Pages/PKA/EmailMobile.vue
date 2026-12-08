<script setup>
/**
 * Peti masuk e-mel versi mobile (dibuka dari ikon loceng di dashboard mobile).
 * Data sama dengan versi desktop (PKA/Email.vue): route /user/email.
 * Kandungan e-mel dibaca dalam BottomSheet melalui iframe urlPapar (cth. /user/email/{id}/papar).
 */
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import BottomSheet from '../Components/BottomSheet.vue'
import HiasanBawah from '../Components/HiasanBawah.vue'
import MobileBottomNav from '../Components/MobileBottomNav.vue'
import { kategoriEmel, urlKandungan } from './emailKategori.js'
import { useSahkan } from '../../composables/useSahkan.js'

const props = defineProps({
    emails: { type: Array, default: () => [] },
    unread: { type: Number, default: 0 },
    urlPapar: { type: Object, default: () => ({ asas: '/pka/email-raw', akhiran: '' }) },
})

const belumDibaca = ref(props.unread)
const dibuka = ref(null)
const urlIframe = computed(() => dibuka.value ? urlKandungan(props.urlPapar, dibuka.value.id) : '')

const buka = (email) => {
    // Server tandakan sebagai dibaca bila iframe dimuatkan
    if (email.unread) belumDibaca.value = Math.max(0, belumDibaca.value - 1)
    email.unread = false
    dibuka.value = email
}

const memuat = ref(false)
const muatSemula = () => router.reload({
    only: ['emails', 'unread'],
    onStart: () => { memuat.value = true },
    onFinish: () => { memuat.value = false; belumDibaca.value = props.unread },
})
const tandaSemua = () => router.post('/email/tanda-dibaca', {}, {
    preserveScroll: true,
    onFinish: () => { belumDibaca.value = props.unread },
})

// ---- Padam ----
const { sahkan } = useSahkan()
const padam = async (email) => {
    if (!(await sahkan({ tajuk: 'Padam e-mel ini?', mesej: `"${email.tajuk}" akan dipadam dari peti masuk.`, butang: 'Padam', bahaya: true }))) return
    router.delete(`/email/${email.id}`, {
        preserveScroll: true,
        onSuccess: () => { dibuka.value = null },
        onFinish: () => { belumDibaca.value = props.unread },
    })
}
const sudahDibaca = computed(() => props.emails.filter(e => !e.unread))
const padamDibaca = async () => {
    if (!(await sahkan({ tajuk: `Padam ${sudahDibaca.value.length} e-mel yang dibaca?`, mesej: 'E-mel yang belum dibaca tidak terjejas.', butang: 'Padam', bahaya: true }))) return
    router.post('/email/padam', { ids: sudahDibaca.value.map(e => e.id) }, {
        preserveScroll: true,
        onFinish: () => { belumDibaca.value = props.unread },
    })
}
</script>

<template>
    <div
        class="relative isolate mx-auto min-h-[100dvh] w-full max-w-md overflow-x-hidden bg-[#f4f8fe] px-4 pb-36 font-jakarta text-[#0e1e3b] antialiased">
        <header class="flex items-center justify-between gap-3 pt-[max(env(safe-area-inset-top),20px)]">
            <a href="/dashboard" aria-label="Kembali ke dashboard"
                class="grid size-11 shrink-0 place-items-center rounded-full bg-white text-[#0e1e3b] shadow-[0_4px_12px_rgba(27,58,107,0.08)] active:scale-95">
                <font-awesome-icon icon="arrow-right" class="rotate-180" />
            </a>
            <button type="button" @click="muatSemula" :disabled="memuat"
                class="h-11 rounded-full bg-white px-4 text-[13px] font-semibold text-[#1a6bf0] shadow-[0_4px_12px_rgba(27,58,107,0.08)] active:scale-95 disabled:opacity-60">
                {{ memuat ? 'Memuat…' : 'Muat semula' }}
            </button>
        </header>

        <div class="relative mt-5 px-1 ">
            <span aria-hidden="true"
                class="pointer-events-none absolute -right-2 -top-4 select-none text-[110px] font-extrabold leading-none tracking-[-0.05em] text-[#0e1e3b]/[0.04]">Inbox</span>
            <h1 class="relative text-[44px] font-semibold leading-none tracking-[-0.04em]">Peti masuk</h1>
            <p class="relative mt-2 text-[13px] text-[#5a6a85]">
                <template v-if="belumDibaca">{{ belumDibaca }} - Emel belum dibaca</template>
                <template v-else>Semua e-mel telah dibaca</template>
                <button v-if="belumDibaca" type="button" @click="tandaSemua" class="ml-1 font-semibold text-[#1a6bf0]">·
                    Tandakan semua
                    dibaca</button>
            </p>
            <button v-if="sudahDibaca.length" type="button" @click="padamDibaca"
                class="relative mt-2 inline-flex items-center gap-1.5 text-[13px] font-semibold text-[#ff3b30] active:opacity-70">
                <font-awesome-icon icon="trash-can" class="text-[12px]" />
                Padam yang dibaca ({{ sudahDibaca.length }})
            </button>
        </div>

        <ul v-if="emails.length" class="mt-5 space-y-2">
            <li v-for="e in emails" :key="e.id">
                <button type="button" @click="buka(e)"
                    class="flex w-full items-start gap-3 rounded-2xl bg-white px-4 py-3.5 text-left shadow-[0_4px_12px_rgba(27,58,107,0.06)] transition active:scale-[0.99]">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full"
                        :class="e.unread ? 'bg-[#1a6bf0]' : 'bg-transparent'"></span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-baseline justify-between gap-3">
                            <span class="truncate text-[14px]"
                                :class="e.unread ? 'font-bold' : 'font-medium text-[#5a6a85]'">{{
                                    e.tajuk }}</span>
                            <span class="shrink-0 text-[11px]"
                                :class="e.unread ? 'font-semibold text-[#1a6bf0]' : 'text-[#8a97ad]'">{{ e.masa
                                }}</span>
                        </span>
                        <span class="mt-0.5 line-clamp-2 block text-[12px] leading-snug text-[#8a97ad]">{{ e.mesej
                        }}</span>
                        <span v-if="e.kategori"
                            class="mt-1.5 inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold"
                            :class="kategoriEmel(e.kategori).kelas">{{ kategoriEmel(e.kategori).label }}</span>
                    </span>
                </button>
            </li>
        </ul>
        <div v-else class="mt-10 flex flex-col items-center text-center">
            <font-awesome-icon icon="bell" class="text-[40px] text-[#c3cbd8]" />
            <p class="mt-3 text-[15px] font-semibold">Peti masuk kosong</p>
            <p class="mt-1 text-[13px] text-[#5a6a85]">Notifikasi sistem akan muncul di sini.</p>
        </div>

        <!-- Baca e-mel -->
        <BottomSheet :buka="!!dibuka" :tajuk="dibuka?.tajuk ?? ''" penuh @tutup="dibuka = null">
            <div class="mb-3 flex gap-2">
                <button type="button" @click="padam(dibuka)" aria-label="Padam e-mel"
                    class="flex shrink-0 items-center justify-center gap-1.5 rounded-full border border-[#ffd3d0] px-4 py-2.5 text-[13px] font-semibold text-[#ff3b30] active:scale-[0.99]">
                    <font-awesome-icon icon="trash-can" /> Padam
                </button>
                <a v-if="dibuka?.url && dibuka.url !== '#'" :href="dibuka.url"
                    class="block flex-1 rounded-full bg-gradient-to-r from-blue-600 to-violet-800 py-2.5 text-center text-[13px] font-semibold text-white active:scale-[0.99]">
                    Buka dalam sistem
                </a>
            </div>
            <iframe v-if="dibuka" :src="urlIframe" title="Kandungan e-mel"
                class="-mx-5 w-[calc(100%+2.5rem)] flex-1 border-0 bg-white"></iframe>
        </BottomSheet>

        <HiasanBawah />
        <MobileBottomNav aktif="home" />
    </div>
</template>
