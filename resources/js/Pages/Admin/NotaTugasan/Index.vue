<script setup>
/**
 * Papan nota tugasan Superadmin: sticky note dalam 3 lajur (Belum / Sedang / Siap).
 * Tambah nota pantas, klik nota untuk edit, seret antara lajur atau guna butang untuk tukar status.
 */
import { computed, nextTick, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import { useSahkan } from '../../../composables/useSahkan.js'

const props = defineProps({
    nota: { type: Array, default: () => [] },
    pilihan: { type: Object, required: true },
})

const LAJUR = [
    { kunci: 'belum', label: 'Belum', titik: 'bg-amber-400' },
    { kunci: 'sedang', label: 'Sedang dibuat', titik: 'bg-blue-500' },
    { kunci: 'siap', label: 'Siap', titik: 'bg-green-500' },
]
const WARNA = {
    kuning: 'bg-[#FFF4B8] ring-[#F5E27A]',
    jambu: 'bg-[#FFE0EC] ring-[#F7B8CF]',
    biru: 'bg-[#DDEEFF] ring-[#AFCFF2]',
    hijau: 'bg-[#DDF6E6] ring-[#A9E2BE]',
    ungu: 'bg-[#EDE4FF] ring-[#CDBBF7]',
}

const ikutStatus = computed(() => Object.fromEntries(LAJUR.map(l => [l.kunci, props.nota.filter(n => n.status === l.kunci)])))
const bilSiap = computed(() => ikutStatus.value.siap.length)
const peratus = computed(() => (props.nota.length ? Math.round((bilSiap.value / props.nota.length) * 100) : 0))

// ---------- Tambah pantas ----------
const baharu = useForm({ tajuk: '', butiran: '', status: 'belum', warna: 'kuning' })
const tambah = () => baharu.post('/admin/nota-tugasan', { preserveScroll: true, onSuccess: () => baharu.reset('tajuk', 'butiran') })

// ---------- Kemas kini ----------
const kemas = (n, data) => router.patch(`/admin/nota-tugasan/${n.id}`, data, { preserveScroll: true, preserveState: true })
const alih = (n, arah) => {
    const i = LAJUR.findIndex(l => l.kunci === n.status) + arah
    if (LAJUR[i]) kemas(n, { status: LAJUR[i].kunci })
}

const diedit = ref(null)
const borang = useForm({ tajuk: '', butiran: '', warna: 'kuning' })
const tajukEl = ref(null)
const bukaEdit = async (n) => {
    diedit.value = n.id
    Object.assign(borang, { tajuk: n.tajuk, butiran: n.butiran ?? '', warna: n.warna })
    await nextTick()
    tajukEl.value?.[0]?.focus()
}
const simpanEdit = (n) => borang.patch(`/admin/nota-tugasan/${n.id}`, { preserveScroll: true, onSuccess: () => { diedit.value = null } })

const { sahkan } = useSahkan()
const padam = async (n) => {
    if (await sahkan({ tajuk: 'Padam nota ini?', mesej: n.tajuk, butang: 'Padam', bahaya: true })) {
        router.delete(`/admin/nota-tugasan/${n.id}`, { preserveScroll: true })
    }
}

// ---------- Seret antara lajur ----------
const diseret = ref(null)
const lajurSasar = ref(null)
const lepas = (status) => {
    if (diseret.value && diseret.value.status !== status) kemas(diseret.value, { status })
    diseret.value = null
    lajurSasar.value = null
}
</script>

<template>
    <AppLayout title="Nota Tugasan">
        <div class="mx-auto w-full max-w-7xl text-[#1E1B3A]">
            <!-- Ringkasan + tambah pantas -->
            <div class="kad-kaca p-5">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[13px] text-[#6B6680]">Perkara yang perlu diedit / disiapkan</p>
                        <p class="mt-1 text-[28px] font-semibold leading-none tabular-nums">{{ bilSiap }} / {{ nota.length }} <span class="text-[14px] font-medium text-[#8E89A6]">siap</span></p>
                    </div>
                    <div class="w-full sm:w-64">
                        <div class="flex justify-between text-[12px] text-[#6B6680]"><span>Kemajuan</span><span class="tabular-nums">{{ peratus }}%</span></div>
                        <div class="mt-1.5 h-2 rounded-full bg-[#EEE9FB] overflow-hidden">
                            <div class="h-full rounded-full bg-[linear-gradient(90deg,#A78BFA,#5B21B6)] transition-[width] duration-500" :style="{ width: `${peratus}%` }"></div>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="tambah" class="mt-5 flex flex-col lg:flex-row gap-2">
                    <input v-model="baharu.tajuk" type="text" maxlength="120" required placeholder="Tambah nota… cth. Betulkan font jam mobile" class="kawalan-elok flex-1" aria-label="Tajuk nota" />
                    <input v-model="baharu.butiran" type="text" maxlength="2000" placeholder="Butiran (pilihan)" class="kawalan-elok lg:w-72" aria-label="Butiran nota" />
                    <div class="flex items-center gap-1.5 px-1" role="radiogroup" aria-label="Warna nota">
                        <button v-for="w in pilihan.warna" :key="w" type="button" role="radio" :aria-checked="baharu.warna === w" :aria-label="w"
                            @click="baharu.warna = w"
                            :class="['w-7 h-7 rounded-full ring-2 transition', WARNA[w], baharu.warna === w ? '!ring-purple-700 scale-110' : '']"></button>
                    </div>
                    <button type="submit" :disabled="baharu.processing || !baharu.tajuk.trim()"
                        class="h-11 px-6 rounded-full bg-purple-900 text-white text-sm font-semibold hover:bg-purple-800 disabled:opacity-50">Tambah</button>
                </form>
            </div>

            <!-- Lajur -->
            <div class="mt-5 grid gap-4 lg:grid-cols-3">
                <section v-for="l in LAJUR" :key="l.kunci" :aria-label="l.label"
                    :class="['rounded-[28px] p-3 ring-1 transition-colors min-h-[240px]', lajurSasar === l.kunci ? 'bg-purple-100/70 ring-purple-300' : 'bg-white/40 ring-white/70']"
                    @dragover.prevent="lajurSasar = l.kunci" @dragleave="lajurSasar === l.kunci && (lajurSasar = null)" @drop.prevent="lepas(l.kunci)">
                    <header class="flex items-center justify-between px-2 pt-1 pb-3">
                        <p class="flex items-center gap-2 text-[14px] font-semibold"><span :class="['w-2.5 h-2.5 rounded-full', l.titik]"></span>{{ l.label }}</p>
                        <span class="min-w-[26px] h-6 px-2 grid place-items-center rounded-full bg-white/80 text-[12px] font-semibold tabular-nums">{{ ikutStatus[l.kunci].length }}</span>
                    </header>

                    <TransitionGroup tag="ul" move-class="transition-transform duration-300" class="space-y-3">
                        <li v-for="n in ikutStatus[l.kunci]" :key="n.id" :draggable="diedit !== n.id"
                            @dragstart="diseret = n" @dragend="diseret = null; lajurSasar = null"
                            :class="['group relative rounded-2xl p-4 ring-1 shadow-[0_10px_22px_-16px_rgba(60,35,130,.55)] transition',
                                WARNA[n.warna] ?? WARNA.kuning, diedit !== n.id && 'cursor-grab active:cursor-grabbing hover:-translate-y-0.5',
                                diseret?.id === n.id && 'opacity-40']">
                            <!-- Mod edit -->
                            <form v-if="diedit === n.id" @submit.prevent="simpanEdit(n)" class="space-y-2">
                                <input ref="tajukEl" v-model="borang.tajuk" type="text" maxlength="120" required aria-label="Tajuk"
                                    class="w-full rounded-xl border-0 bg-white/80 text-[14px] font-semibold focus:ring-2 focus:ring-purple-500" />
                                <textarea v-model="borang.butiran" rows="3" maxlength="2000" aria-label="Butiran" placeholder="Butiran"
                                    class="w-full rounded-xl border-0 bg-white/80 text-[13px] focus:ring-2 focus:ring-purple-500"></textarea>
                                <div class="flex items-center gap-1.5">
                                    <button v-for="w in pilihan.warna" :key="w" type="button" :aria-label="w" @click="borang.warna = w"
                                        :class="['w-6 h-6 rounded-full ring-2', WARNA[w], borang.warna === w ? '!ring-purple-700' : '']"></button>
                                    <span class="flex-1"></span>
                                    <button type="button" @click="diedit = null" class="h-8 px-3 rounded-full text-[12px] font-medium hover:bg-white/70">Batal</button>
                                    <button type="submit" :disabled="borang.processing" class="h-8 px-4 rounded-full bg-purple-900 text-white text-[12px] font-semibold disabled:opacity-50">Simpan</button>
                                </div>
                            </form>

                            <!-- Paparan -->
                            <template v-else>
                                <button type="button" @click="bukaEdit(n)" class="block w-full text-left" :aria-label="`Edit: ${n.tajuk}`">
                                    <p :class="['text-[14px] font-semibold leading-snug break-words', n.status === 'siap' && 'line-through text-[#1E1B3A]/55']">{{ n.tajuk }}</p>
                                    <p v-if="n.butiran" class="mt-1.5 text-[12.5px] leading-relaxed text-[#1E1B3A]/75 whitespace-pre-line break-words">{{ n.butiran }}</p>
                                </button>
                                <div class="mt-3 flex items-center gap-1">
                                    <span class="text-[11px] text-[#1E1B3A]/50">{{ n.status === 'siap' && n.siap_pada ? `Siap ${n.siap_pada}` : n.dikemas_kini }}</span>
                                    <span class="flex-1"></span>
                                    <button v-if="n.status !== 'belum'" type="button" @click="alih(n, -1)" aria-label="Alih ke lajur sebelum"
                                        class="grid place-items-center w-7 h-7 rounded-full text-[#1E1B3A]/60 hover:bg-white/70">‹</button>
                                    <button v-if="n.status !== 'siap'" type="button" @click="kemas(n, { status: 'siap' })"
                                        class="h-7 px-2.5 rounded-full bg-white/80 text-[11px] font-semibold text-green-700 hover:bg-white">✓ Siap</button>
                                    <button v-if="n.status !== 'siap'" type="button" @click="alih(n, 1)" aria-label="Alih ke lajur seterusnya"
                                        class="grid place-items-center w-7 h-7 rounded-full text-[#1E1B3A]/60 hover:bg-white/70">›</button>
                                    <button type="button" @click="padam(n)" aria-label="Padam nota"
                                        class="grid place-items-center w-7 h-7 rounded-full text-red-600/70 opacity-0 group-hover:opacity-100 focus-visible:opacity-100 hover:bg-white/70">✕</button>
                                </div>
                            </template>
                        </li>
                    </TransitionGroup>

                    <p v-if="!ikutStatus[l.kunci].length" class="px-3 py-8 text-center text-[13px] text-[#8E89A6]">
                        {{ l.kunci === 'belum' ? 'Tiada nota. Tambah di atas.' : 'Seret nota ke sini.' }}
                    </p>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
