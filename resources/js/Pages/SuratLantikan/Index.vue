<script setup>
/**
 * PKA / PPKJ: surat lantikan sendiri. Susun atur sama dengan kad di halaman Lantikan Admin:
 * kad nama + langkah (kiri) dan kad surat dengan pratonton + tindakan (kanan).
 */
import { computed, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import AppLayout from '../../Layouts/AppLayout.vue'
import { useSahkan } from '../../composables/useSahkan.js'

defineProps({ surats: Array })

const user = computed(() => usePage().props.auth?.user ?? {})
const personel = computed(() => usePage().props.auth?.personel ?? {})

const muatNaik = (surat, event) => {
    const fail = event.target.files?.[0]
    event.target.value = ''
    if (fail) router.post(`/surat-lantikan/${surat.id}/pengesahan`, { fail }, { forceFormData: true, preserveScroll: true })
}

const langkah = (s) => [
    { label: 'Surat diterima', siap: true, masa: s.dimuat_naik_pada },
    { label: 'Tandatangan digital', siap: s.status === 'disahkan' },
    { label: 'Dihantar semula kepada Admin', siap: s.status === 'disahkan', masa: s.disahkan_pada },
]

const { sahkan } = useSahkan()
// Demo: tandatangan automatik (muat naik manual dilumpuhkan buat masa ini)
const MUAT_NAIK_MANUAL = false
const hantarAdmin = async (s) => {
    const ok = await sahkan({ tajuk: 'Tandatangan & hantar ke Admin?', mesej: 'Akuan penerimaan akan ditandatangani secara digital atas nama anda dan surat dihantar kepada Admin sebagai pengesahan lantikan.', butang: 'Tandatangan & hantar' })
    if (ok) router.post(`/surat-lantikan/${s.id}/tandatangan`, {}, { preserveScroll: true })
}

const pdfUrl = (url) => `${url}#toolbar=0&navpanes=0&view=FitH`
const pratonton = ref(null) // { tajuk, url, imej }
</script>

<template>
    <AppLayout title="Surat Lantikan">
        <div class="space-y-4 pb-10">
            <div v-for="s in surats" :key="s.id" class="grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)] gap-3">
                <!-- Kad nama + langkah -->
                <div class="kad-kaca-kecil p-5 flex flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-700">Surat lantikan</p>
                            <p class="mt-1 font-semibold text-sm text-gray-900">{{ user.name }}</p>
                            <p v-if="personel?.jawatan" class="text-xs text-gray-600">{{ personel.jawatan }} <span v-if="personel.gred">· {{ personel.gred }}</span></p>
                            <p class="mt-2 inline-flex px-2.5 py-0.5 rounded-full bg-purple-100 text-[11px] font-semibold text-purple-900">
                                {{ s.peranan }}<template v-if="user.aras && s.jenis === 'pka'"> · Aras {{ user.aras }}</template>
                            </p>
                        </div>
                        <span v-if="s.status === 'disahkan'" class="shrink-0 px-2.5 py-1 text-[11px] font-semibold rounded-full bg-green-100 text-green-800">Disahkan</span>
                        <span v-else class="shrink-0 px-2.5 py-1 text-[11px] font-semibold rounded-full bg-amber-100 text-amber-800">Menunggu pengesahan anda</span>
                    </div>

                    <ol class="mt-5 space-y-2 text-xs">
                        <li v-for="(l, i) in langkah(s)" :key="i" class="flex items-center gap-2">
                            <span :class="['grid place-items-center w-5 h-5 rounded-full text-[10px] font-bold',
                                l.siap ? 'bg-green-600 text-white' : 'bg-white text-gray-400 ring-1 ring-gray-300']">{{ l.siap ? '✓' : i + 1 }}</span>
                            <span :class="l.siap ? 'text-gray-800 font-medium' : 'text-gray-500'">{{ l.label }}</span>
                            <span v-if="l.masa" class="ml-auto text-[10px] text-gray-400">{{ l.masa }}</span>
                        </li>
                    </ol>

                    <!-- Pengesahan: hantar surat ditandatangani kepada Admin -->
                    <div class="mt-auto pt-5">
                        <p v-if="s.status === 'disahkan'" class="flex items-center justify-center gap-2 h-11 rounded-2xl bg-green-50 ring-1 ring-green-200 text-[13px] font-semibold text-green-800">
                            ✓ Disahkan &amp; dihantar ke Admin
                        </p>
                        <template v-else>
                            <button type="button" @click="hantarAdmin(s)"
                                class="w-full h-11 rounded-2xl bg-[linear-gradient(160deg,#8B5CF6,#5B21B6)] text-white text-[13px] font-semibold shadow-[inset_0_1px_0_rgba(255,255,255,.4),0_12px_22px_-12px_rgba(91,33,182,.9)] hover:brightness-110 disabled:opacity-40 disabled:cursor-not-allowed disabled:shadow-none">
                                Tandatangan &amp; hantar ke Admin
                            </button>
                            <p class="mt-1.5 text-center text-[11px] text-gray-500">Tandatangan digital dijana automatik pada akuan penerimaan.</p>
                        </template>
                    </div>
                </div>

                <!-- Kad surat: pratonton + tindakan -->
                <div class="kad-kaca-kecil overflow-hidden flex flex-col sm:flex-row p-2 gap-2">
                    <div class="relative sm:w-[190px] shrink-0 h-[240px] rounded-[18px] bg-[#EEEAF6] overflow-hidden ring-1 ring-white">
                        <img v-if="s.imej_lantikan" :src="s.lihat_lantikan" :alt="`Surat lantikan ${s.peranan}`" class="w-full h-full object-cover object-top">
                        <iframe v-else :src="pdfUrl(s.lihat_lantikan)" :title="`Pratonton surat lantikan ${s.peranan}`" loading="lazy" tabindex="-1"
                            class="w-full h-full pointer-events-none bg-white"></iframe>
                        <button type="button" @click="pratonton = { tajuk: s.peranan, url: s.lihat_lantikan, imej: s.imej_lantikan }"
                            class="absolute inset-x-2 bottom-2 h-8 grid place-items-center rounded-lg bg-white/95 text-[11px] font-semibold text-purple-900 shadow hover:bg-purple-50">Buka pratonton penuh</button>
                    </div>

                    <div class="flex-1 min-w-0 p-3 flex flex-col">
                        <p class="text-sm font-semibold text-gray-900">{{ s.nama_fail_lantikan }}</p>
                        <p class="text-xs text-gray-500">Diterima {{ s.dimuat_naik_pada }}</p>
                        <p class="mt-3 text-xs text-gray-600 leading-relaxed">Semak surat, kemudian klik Tandatangan &amp; hantar ke Admin. Akuan penerimaan ditandatangani secara digital.</p>
                        <p v-if="s.nama_fail_pengesahan" class="mt-2 text-xs text-green-700 truncate">
                            Dimuat naik: <a :href="s.url_pengesahan" class="font-semibold hover:underline">{{ s.nama_fail_pengesahan }}</a>
                        </p>

                        <div class="mt-auto pt-4 flex flex-wrap gap-2">
                            <a :href="s.url_lantikan"
                                class="h-9 px-4 inline-flex items-center rounded-full ring-1 ring-purple-300 text-purple-900 text-xs font-semibold hover:bg-purple-50">Muat turun</a>
                            <label v-if="MUAT_NAIK_MANUAL" class="h-9 px-4 inline-flex items-center cursor-pointer rounded-full ring-1 ring-purple-300 text-purple-900 text-xs font-semibold hover:bg-purple-50">
                                {{ s.nama_fail_pengesahan ? 'Tukar fail ditandatangani' : 'Muat naik surat ditandatangani' }}
                                <input type="file" accept=".pdf,.jpg,.jpeg,.png" class="sr-only" @change="muatNaik(s, $event)">
                            </label>
                        </div>
                        <p v-if="$page.props.errors.fail" class="mt-2 text-xs text-red-600">{{ $page.props.errors.fail }}</p>
                    </div>
                </div>
            </div>

            <div v-if="!surats.length" class="kad-kaca p-10 text-center text-sm text-gray-500">
                Surat lantikan anda belum dimuat naik oleh Admin. Anda akan menerima e-mel apabila ia tersedia.
            </div>
        </div>

        <!-- Modal pratonton penuh -->
        <Teleport to="body">
            <div v-if="pratonton" class="fixed inset-0 z-[80] grid place-items-center bg-[#1E1B3A]/30 backdrop-blur-md p-4" @click.self="pratonton = null"
                role="dialog" aria-modal="true" :aria-label="`Pratonton surat lantikan ${pratonton.tajuk}`">
                <div class="modal-kaca flex h-[92vh] w-full max-w-[880px] flex-col overflow-hidden p-2.5">
                    <div class="flex items-center justify-between gap-3 px-4 py-2.5">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#6E4FC4]">Pratonton surat lantikan</p>
                            <p class="truncate text-sm font-semibold text-[#1E1B3A]">{{ pratonton.tajuk }}</p>
                        </div>
                        <button type="button" @click="pratonton = null" aria-label="Tutup"
                            class="grid h-9 w-9 place-items-center rounded-full bg-white/60 ring-1 ring-white text-[#4A4566] hover:bg-white">✕</button>
                    </div>
                    <div class="flex-1 min-h-0 rounded-[22px] bg-[#EEEAF6] overflow-auto">
                        <img v-if="pratonton.imej" :src="pratonton.url" alt="Surat lantikan" class="mx-auto my-6 max-w-[794px] w-[calc(100%-32px)] bg-white shadow-lg">
                        <iframe v-else :src="pratonton.url" :title="`Surat lantikan ${pratonton.tajuk}`" class="w-full h-full"></iframe>
                    </div>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>

<style scoped>
.kad-kaca-kecil {
    border-radius: 24px;
    background: linear-gradient(160deg, rgba(255, 255, 255, .78) 0%, rgba(243, 238, 255, .55) 100%);
    border: 1px solid rgba(255, 255, 255, .9);
    box-shadow: inset 0 1px 0 #fff, 0 16px 34px -24px rgba(60, 35, 130, .5);
    backdrop-filter: blur(14px);
}
.modal-kaca {
    border-radius: 32px;
    background: linear-gradient(160deg, rgba(255, 255, 255, .72) 0%, rgba(237, 231, 251, .55) 100%);
    border: 1px solid rgba(255, 255, 255, .85);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .95), 0 40px 90px -30px rgba(30, 20, 80, .55);
    backdrop-filter: blur(24px) saturate(1.3);
}
</style>
