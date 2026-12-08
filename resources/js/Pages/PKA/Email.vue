<script setup>
/**
 * Peti masuk e-mel (desktop). Dipakai oleh PKA (/pka/email-preview) dan
 * Pegawai Bertugas (/user/email). Kandungan dibaca melalui iframe urlPapar.
 */
import { computed, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AppLayout from '../../Layouts/AppLayout.vue'
import EmailMobile from './EmailMobile.vue'
import { useIsMobile } from '../../composables/useIsMobile.js'
import { useSahkan } from '../../composables/useSahkan.js'
import { kategoriEmel, urlKandungan } from './emailKategori.js'

const props = defineProps({
    emails: { type: Array, default: () => [] },
    unread: { type: Number, default: 0 },
    urlPapar: { type: Object, default: () => ({ asas: '/pka/email-raw', akhiran: '' }) },
})

// Pegawai Bertugas di telefon dapat peti masuk versi mobile
const isMobile = useIsMobile()
const paparanMobile = computed(() => usePage().props.auth?.user?.role === 'pegawai_bertugas' && isMobile.value)

const belumDibaca = ref(props.unread)
const tapis = ref('semua') // semua | belum
const senarai = computed(() => tapis.value === 'belum' ? props.emails.filter(e => e.unread) : props.emails)

const aktif = ref(null)
const urlIframe = ref('')

const buka = (email) => {
    if (email.unread) belumDibaca.value = Math.max(0, belumDibaca.value - 1)
    email.unread = false
    aktif.value = email
    urlIframe.value = urlKandungan(props.urlPapar, email.id)
}

const segarkan = () => { belumDibaca.value = props.unread }
const muatSemula = () => router.reload({ only: ['emails', 'unread'], onFinish: segarkan })
const tandaSemua = () => router.post('/email/tanda-dibaca', {}, { preserveScroll: true, onFinish: segarkan })

// ---- Padam ----
const { sahkan } = useSahkan()
const padam = async (email) => {
    if (!(await sahkan({ tajuk: 'Padam e-mel ini?', mesej: `"${email.tajuk}" akan dipadam dari peti masuk.`, butang: 'Padam', bahaya: true }))) return
    router.delete(`/email/${email.id}`, {
        preserveScroll: true,
        onSuccess: () => { if (aktif.value?.id === email.id) aktif.value = null },
        onFinish: segarkan,
    })
}
const sudahDibaca = computed(() => props.emails.filter(e => !e.unread))
const padamDibaca = async () => {
    if (!(await sahkan({ tajuk: `Padam ${sudahDibaca.value.length} e-mel yang dibaca?`, mesej: 'E-mel yang belum dibaca tidak terjejas.', butang: 'Padam', bahaya: true }))) return
    router.post('/email/padam', { ids: sudahDibaca.value.map(e => e.id) }, {
        preserveScroll: true,
        onSuccess: () => { if (aktif.value && !aktif.value.unread) aktif.value = null },
        onFinish: segarkan,
    })
}
</script>

<template>
    <EmailMobile v-if="paparanMobile" :emails="emails" :unread="unread" :url-papar="urlPapar" />

    <AppLayout v-else>
        <div class="flex items-center justify-between mb-4 font-['Poppins']">
            <div>
                <h2 class="text-xl font-bold text-gray-800">Peti Masuk E-mel</h2>
                <p class="text-sm text-gray-500 mt-0.5">
                    <template v-if="belumDibaca">{{ belumDibaca }} e-mel belum dibaca</template>
                    <template v-else>Semua e-mel telah dibaca</template>
                </p>
            </div>
            <div class="flex gap-2">
                <button v-if="belumDibaca" @click="tandaSemua"
                    class="px-3 py-1.5 text-sm font-semibold text-gray-600 bg-white border border-gray-200 rounded-lg shadow-sm hover:bg-purple-50 hover:text-purple-700">
                    ✓ Tandakan semua dibaca
                </button>
                <button v-if="sudahDibaca.length" @click="padamDibaca"
                    class="px-3 py-1.5 text-sm font-semibold text-red-600 bg-white border border-gray-200 rounded-lg shadow-sm hover:bg-red-50">
                    Padam yang dibaca ({{ sudahDibaca.length }})
                </button>
                <button @click="muatSemula"
                    class="px-3 py-1.5 text-sm font-semibold text-gray-600 bg-white border border-gray-200 rounded-lg shadow-sm hover:bg-purple-50 hover:text-purple-700">
                    ⟳ Muat Semula
                </button>
            </div>
        </div>

        <div
            class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden flex h-[750px] font-['Poppins']">
            <!-- SENARAI INBOX -->
            <div class="w-1/3 min-w-[280px] border-r border-gray-200 flex flex-col">
                <div class="p-3 border-b border-gray-200 bg-gray-50 flex items-center gap-1">
                    <button v-for="t in [{ k: 'semua', l: 'Semua' }, { k: 'belum', l: 'Belum dibaca' }]" :key="t.k"
                        @click="tapis = t.k" :class="['px-3 py-1 text-xs font-semibold rounded-full transition-colors',
                            tapis === t.k ? 'bg-purple-600 text-white' : 'text-gray-600 hover:bg-gray-200']">
                        {{ t.l }}
                        <span v-if="t.k === 'belum' && belumDibaca" class="ml-1">({{ belumDibaca }})</span>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto divide-y divide-gray-100">
                    <div v-for="e in senarai" :key="e.id" @click="buka(e)"
                        :class="['group relative p-4 pr-10 cursor-pointer border-l-4 transition-colors',
                            aktif?.id === e.id ? 'bg-purple-50 border-purple-500' : 'hover:bg-gray-50 border-transparent']">
                        <div class="flex justify-between items-baseline gap-2 mb-0.5">
                            <p :class="['text-sm truncate', e.unread ? 'font-bold text-gray-900' : 'text-gray-600']">
                                <span v-if="e.unread"
                                    class="inline-block size-2 rounded-full bg-purple-600 mr-1.5 align-middle"></span>
                                {{ e.pengirim ?? 'Sistem PKA' }}
                            </p>
                            <p
                                :class="['text-[10px] shrink-0', e.unread ? 'font-bold text-purple-600' : 'text-gray-400']">
                                {{
                                    e.masa }}</p>
                        </div>
                        <p :class="['text-xs truncate', e.unread ? 'font-bold text-gray-800' : 'text-gray-500']">{{
                            e.tajuk }}
                        </p>
                        <p class="text-xs text-gray-400 truncate mt-0.5">{{ e.mesej }}</p>
                        <span v-if="e.kategori"
                            :class="['inline-block mt-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold', kategoriEmel(e.kategori).kelas]">
                            {{ kategoriEmel(e.kategori).label }}
                        </span>
                        <button type="button" @click.stop="padam(e)" title="Padam" aria-label="Padam e-mel"
                            class="absolute right-2 bottom-3 p-1.5 rounded-lg text-gray-400 opacity-0 group-hover:opacity-100 focus:opacity-100 hover:bg-red-50 hover:text-red-600 transition">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                                stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                            </svg>
                        </button>
                    </div>

                    <div v-if="!senarai.length" class="p-8 text-center text-gray-400 text-sm">
                        {{ tapis === 'belum' ? 'Tiada e-mel belum dibaca.' : 'Peti masuk anda kosong.' }}
                    </div>
                </div>
            </div>

            <!-- PAPARAN E-MEL -->
            <div class="flex-1 bg-gray-50 flex flex-col min-w-0">
                <div class="px-5 border-b border-gray-200 bg-white h-16 flex items-center justify-between gap-4">
                    <template v-if="aktif">
                        <div class="min-w-0">
                            <p class="font-bold text-gray-800 truncate">{{ aktif.tajuk }}</p>
                            <p class="text-xs text-gray-400">{{ aktif.pengirim ?? 'Sistem PKA' }} · {{ aktif.tarikh }}
                            </p>
                        </div>
                        <div class="shrink-0 flex items-center gap-2">
                            <button type="button" @click="padam(aktif)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-red-600 border border-red-200 rounded-lg hover:bg-red-50">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.8" stroke="currentColor" class="size-4">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg> Padam
                            </button>
                            <a v-if="aktif.url && aktif.url !== '#'" :href="aktif.url"
                                class="px-3 py-1.5 text-xs font-semibold text-white bg-purple-600 rounded-lg hover:bg-purple-700">
                                Buka dalam sistem →
                            </a>
                        </div>
                    </template>
                    <span v-else class="text-xs text-gray-400 font-medium">Pilih e-mel untuk dibaca</span>
                </div>
                <iframe v-if="aktif" :src="urlIframe" class="w-full flex-1 border-0 bg-white" title="Kandungan e-mel" />
                <div v-else class="flex-1 flex flex-col items-center justify-center text-gray-400">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                        class="size-12 text-gray-300">
                        <path
                            d="M1.5 8.67v8.58a3 3 0 0 0 3 3h15a3 3 0 0 0 3-3V8.67l-8.928 5.493a3 3 0 0 1-3.144 0L1.5 8.67Z" />
                        <path
                            d="M22.5 6.908V6.75a3 3 0 0 0-3-3h-15a3 3 0 0 0-3 3v.158l9.714 5.978a1.5 1.5 0 0 0 1.572 0L22.5 6.908Z" />
                    </svg>
                    <p class="mt-2 text-sm">Sila pilih e-mel dari senarai di sebelah kiri.</p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
