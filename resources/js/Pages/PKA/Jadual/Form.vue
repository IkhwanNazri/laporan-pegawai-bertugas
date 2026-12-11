<script setup>
/**
 * Borang jadual bertugas PKA (harian / mingguan).
 * 1. Langkah A: pilih pegawai (cari, atau ikut bahagian)
 * 2. Langkah B: aras, tarikh / minggu & pegawai ganti
 * Kanan: slip pratonton & Lampiran rasmi yang dikemas kini serta-merta.
 *
 * State dikongsi: Borang/useBorangJadual.js. Gaya: Borang/borang-jadual.css.
 */
import { Link } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import BarTindakan from './Borang/BarTindakan.vue'
import LangkahButiran from './Borang/LangkahButiran.vue'
import LangkahPegawai from './Borang/LangkahPegawai.vue'
import NavLangkah from './Borang/NavLangkah.vue'
import PratontonLampiran from './Borang/PratontonLampiran.vue'
import SlipPratonton from './Borang/SlipPratonton.vue'
import { sediakanBorangJadual } from './Borang/useBorangJadual'
import './Borang/borang-jadual.css'

const props = defineProps({
    jenis: { type: String, default: 'harian' }, // 'harian' | 'mingguan'
    bahagians: { type: Array, default: () => [] }, // [{ id, nama, singkatan, bilangan }]
    pegawais: { type: Array, default: () => [] }, // [{ nokp, name, jawatan, gred, gred_no, bahagian_id, email }]
    senaraiAras: { type: Array, default: () => ['5', '6', '7', '8', '9', '10'] },
    gredDikecualikan: { type: Number, default: 48 }, // gred ini ke atas dikecualikan
    jadual: { type: Object, default: null }, // ada = mod edit
    jadualSedia: { type: Array, default: () => [] }, // jadual sedia ada untuk pratonton Lampiran
})

const { isMingguan, isEdit, form, submit, langkah, langkahA, keLangkah, arah, pegawaiAsalTiada } = sediakanBorangJadual(props)

const tabs = [
    { kunci: 'harian', label: 'Harian', href: '/pka/jadual/harian' },
    { kunci: 'mingguan', label: 'Mingguan', href: '/pka/jadual/mingguan' },
]
const tema = isMingguan ? 'tema-oren' : 'tema-ungu'

// Tajuk dipecah ikut perkataan untuk pendedahan bertopeng
const kataTajuk = `${isEdit ? 'Kemas kini jadual' : 'Jadual bertugas'} ${isMingguan ? 'mingguan' : 'harian'}`.split(' ')

// Enter pada langkah A = seterusnya; pada langkah B = simpan
const hantar = () => {
    if (langkah.value === 'B') submit()
    else if (langkahA.value) keLangkah('B')
}
</script>

<template>
    <AppLayout>
        <div class="borang-jadual contents">
        <div :class="['mx-auto w-full max-w-[1180px] pb-12 xl:max-w-[1680px]', tema]">
            <!-- Kepala halaman -->
            <p class="masuk text-xs text-[#6B6675] dark:text-[#8F8AA8]">
                <Link href="/pka/jadual" class="hover:text-[var(--aksen)]">Jadual</Link>
                <span class="mx-1 text-[#B9B4C4]">/</span>{{ isEdit ? 'Kemas kini jadual' : `Jadual ${isMingguan ? 'mingguan' : 'harian'}` }}
            </p>
            <div class="mt-1 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="tajuk-halaman" :aria-label="kataTajuk.join(' ')">
                        <span v-for="(k, i) in kataTajuk" :key="i" class="topeng" aria-hidden="true">
                            <span class="kata" :style="{ '--i': i }">{{ k }}</span>
                        </span>
                    </h1>
                    <p class="masuk mt-1.5 text-[15px] text-[#6B6675] dark:text-[#8F8AA8]" style="--tunda: 240ms">
                        {{ isMingguan ? 'Tetapkan pegawai bertugas bagi satu minggu (Isnin hingga Jumaat).' : 'Tetapkan pegawai bertugas bagi satu tarikh.' }}
                        E-mel makluman dihantar selepas disimpan.
                    </p>
                </div>
                <div v-if="!isEdit" class="segmen masuk" style="--tunda: 200ms" role="tablist">
                    <Link v-for="t in tabs" :key="t.kunci" :href="t.href" role="tab" :aria-selected="t.kunci === jenis"
                        :class="['segmen-item tekan', `tab-${t.kunci}`, { aktif: t.kunci === jenis }]">
                        <span class="tab-titik" aria-hidden="true"></span>{{ t.label }}
                    </Link>
                </div>
            </div>

            <div
                class="mt-5 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px] xl:grid-cols-[minmax(0,1.2fr)_290px_minmax(0,0.9fr)]">
                <!-- ================= BORANG ================= -->
                <form @submit.prevent="hantar" class="min-w-0 space-y-6">
                    <!-- Ralat / amaran -->
                    <div v-if="Object.keys(form.errors).length" role="alert" class="notis">
                        <span class="titik bg-[#B42318]"></span>
                        <div>
                            <p class="font-semibold text-[#B42318] dark:text-[#FCA5A5]">Sila semak maklumat berikut</p>
                            <ul class="mt-1 space-y-0.5">
                                <li v-for="(msg, key) in form.errors" :key="key">{{ msg }}</li>
                            </ul>
                        </div>
                    </div>
                    <div v-if="pegawaiAsalTiada" role="alert" class="notis">
                        <span class="titik bg-[#C77700]"></span>
                        <p>Pegawai asal jadual ini tiada dalam senarai pegawai layak (tidak aktif, tiada rekod personel
                            atau gred {{ gredDikecualikan }} ke atas). Sila pilih pegawai lain sebelum menyimpan.</p>
                    </div>

                    <section class="kad kad-langkah masuk" style="--tunda: 120ms">
                        <NavLangkah />

                        <!-- Panel meluncur ke tepi -->
                        <div class="pentas-langkah pt-3">
                            <Transition :name="arah === 'depan' ? 'geser-kiri' : 'geser-kanan'">
                                <div v-if="langkah === 'A'" key="A" class="panel">
                                    <LangkahPegawai />
                                </div>
                                <div v-else key="B" class="panel">
                                    <LangkahButiran />
                                </div>
                            </Transition>
                        </div>
                    </section>

                    <BarTindakan />
                </form>

                <SlipPratonton />
                <PratontonLampiran />
            </div>
        </div>
        </div>
    </AppLayout>
</template>
