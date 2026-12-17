<script setup>
/**
 * Muat turun laporan (Demo SPB 9/12/2026 perkara 9). Senarai bahagian sudah ditapis ikut peranan di pelayan.
 *  (a) Laporan pematuhan jadual: bahagian + julat tarikh, PDF atau CSV (Excel)
 *  (b) Laporan harian (LPB, Lampiran C): bahagian + tarikh, PDF
 * Muat turun guna pautan biasa (bukan Inertia) supaya pelayar terus menyimpan fail.
 * Dipapar sebagai section dalam halaman Laporan (PKA, PPKJ) dan halaman Laporan Admin.
 * Bahagian dipilih guna cip (tiada dropdown).
 */
import { computed, reactive } from 'vue'

const props = defineProps({
    bahagians: { type: Array, default: () => [] },
    lalai: { type: Object, required: true },
    papar: { type: String, default: 'semua' }, // semua | pematuhan | harian
})

const pematuhan = reactive({ bahagian_id: '', dari: props.lalai.dari, hingga: props.lalai.hingga, format: 'pdf' })
const harian = reactive({ bahagian_id: '', tarikh: props.lalai.tarikh })

const pautan = (laluan, data) => `/muat-turun-laporan/${laluan}?` + new URLSearchParams(Object.entries(data).filter(([, v]) => v !== '')).toString()
const julatSah = computed(() => pematuhan.dari && pematuhan.hingga && pematuhan.dari <= pematuhan.hingga)

const label = (b) => `${b.kod_bahagian} - ${b.nama_bahagian}${b.aras ? ` (Aras ${b.aras})` : ''}`
const namaBahagian = (id) => {
    const b = props.bahagians.find((x) => x.id === id)
    return b ? label(b) : 'Semua bahagian dalam skop anda'
}

// Tarikh tempatan YYYY-MM-DD (elak anjakan zon waktu toISOString)
const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const hariDari = (n) => { const d = new Date(); d.setDate(d.getDate() + n); return iso(d) }
const paparTarikh = (s) => s ? new Date(`${s}T00:00`).toLocaleDateString('ms-MY', { weekday: 'long', day: '2-digit', month: '2-digit', year: 'numeric' }) : ''

const pratetapJulat = [
    { id: '7h', label: '7 hari', julat: () => [hariDari(-6), hariDari(0)] },
    { id: 'ini', label: 'Bulan ini', julat: () => { const d = new Date(); return [iso(new Date(d.getFullYear(), d.getMonth(), 1)), iso(d)] } },
    { id: 'lepas', label: 'Bulan lepas', julat: () => { const d = new Date(); return [iso(new Date(d.getFullYear(), d.getMonth() - 1, 1)), iso(new Date(d.getFullYear(), d.getMonth(), 0))] } },
]
const pratetapAktif = computed(() => pratetapJulat.find((p) => p.julat().join() === `${pematuhan.dari},${pematuhan.hingga}`)?.id)
const pilihJulat = (p) => { [pematuhan.dari, pematuhan.hingga] = p.julat() }
const bilHari = computed(() => julatSah.value ? Math.round((new Date(pematuhan.hingga) - new Date(pematuhan.dari)) / 864e5) + 1 : 0)

const pratetapHarian = [{ label: 'Hari ini', n: 0 }, { label: 'Semalam', n: -1 }]

// Maklum balas butang: sedia -> muat -> siap -> sedia
const keadaan = reactive({ pematuhan: 'sedia', harian: 'sedia' })
const tanda = (kunci) => {
    if (keadaan[kunci] !== 'sedia') return
    keadaan[kunci] = 'muat'
    setTimeout(() => { keadaan[kunci] = 'siap' }, 900)
    setTimeout(() => { keadaan[kunci] = 'sedia' }, 2400)
}

const cip = (aktif) => ['cip', aktif ? 'cip-aktif' : 'cip-biasa']
const input = 'kawalan-elok mt-1.5 tabular-nums'
</script>

<template>
    <section aria-labelledby="tajuk-muat-turun">
        <h2 id="tajuk-muat-turun" class="mb-3 flex items-center gap-2 text-base font-bold uppercase text-gray-800 dark:text-gray-100">
            <span class="h-6 w-2 rounded-full bg-purple-600"></span>Muat turun laporan</h2>

        <div :class="['grid gap-6', papar === 'semua' && 'lg:grid-cols-2', papar !== 'semua' && 'max-w-2xl']">
            <!-- (a) Pematuhan jadual -->
            <section v-if="papar !== 'harian'" class="kad-kaca kad-masuk flex flex-col p-6" style="--tunda: 0ms">
                <h3 class="text-base font-bold text-gray-800 dark:text-gray-100">Laporan pematuhan jadual</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Setiap hari bertugas dalam tempoh dipilih: dihantar atau tidak, tepat masa (sebelum 9.00 pagi hari bekerja berikutnya) atau lewat, dan bilangan isu.</p>

                <!-- Bahagian -->
                <fieldset class="mt-5">
                    <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">Bahagian</legend>
                    <div role="radiogroup" class="baris-cip mt-1.5">
                        <button type="button" role="radio" :aria-checked="pematuhan.bahagian_id === ''" :class="cip(pematuhan.bahagian_id === '')" @click="pematuhan.bahagian_id = ''">Semua</button>
                        <button v-for="b in bahagians" :key="b.id" type="button" role="radio" :title="label(b)"
                            :aria-checked="pematuhan.bahagian_id === b.id" :class="cip(pematuhan.bahagian_id === b.id)" @click="pematuhan.bahagian_id = b.id">{{ b.kod_bahagian }}</button>
                    </div>
                    <Transition name="pudar" mode="out-in">
                        <p :key="pematuhan.bahagian_id" class="mt-1.5 truncate text-xs text-gray-500 dark:text-gray-400">{{ namaBahagian(pematuhan.bahagian_id) }}</p>
                    </Transition>
                </fieldset>

                <!-- Tempoh -->
                <fieldset class="mt-4">
                    <div class="flex items-center justify-between">
                        <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">Tempoh</legend>
                        <span v-if="julatSah" class="text-xs text-gray-500 dark:text-gray-400">
                            <Transition name="naik" mode="out-in"><span :key="bilHari" class="inline-block font-semibold tabular-nums text-purple-700 dark:text-purple-300">{{ bilHari }}</span></Transition> hari
                        </span>
                    </div>
                    <div class="mt-1.5 flex flex-wrap gap-2">
                        <button v-for="p in pratetapJulat" :key="p.id" type="button" :aria-pressed="pratetapAktif === p.id"
                            :class="cip(pratetapAktif === p.id)" @click="pilihJulat(p)">{{ p.label }}</button>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400">Dari
                            <input v-model="pematuhan.dari" type="date" :class="input">
                        </label>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400">Hingga
                            <input v-model="pematuhan.hingga" type="date" :min="pematuhan.dari" :class="[input, !julatSah && 'gegar']">
                        </label>
                    </div>
                    <Transition name="pudar">
                        <p v-if="!julatSah" role="alert" class="mt-1.5 text-xs text-red-600">Tarikh "hingga" mesti sama atau selepas tarikh "dari".</p>
                    </Transition>
                </fieldset>

                <!-- Format + butang -->
                <div class="mt-auto flex items-center gap-3 pt-6">
                    <div role="radiogroup" aria-label="Format fail" class="segmen">
                        <span class="segmen-penunjuk" :style="{ transform: pematuhan.format === 'csv' ? 'translateX(100%)' : 'none' }"></span>
                        <button type="button" role="radio" :aria-checked="pematuhan.format === 'pdf'" :class="['segmen-pilihan', pematuhan.format === 'pdf' && 'segmen-aktif']" @click="pematuhan.format = 'pdf'">PDF</button>
                        <button type="button" role="radio" :aria-checked="pematuhan.format === 'csv'" :class="['segmen-pilihan', pematuhan.format === 'csv' && 'segmen-aktif']" @click="pematuhan.format = 'csv'">Excel</button>
                    </div>
                    <a :href="julatSah ? pautan('pematuhan', pematuhan) : undefined" :aria-disabled="!julatSah"
                        :class="pematuhan.format === 'pdf' ? 'butang-merah' : 'butang-hijau',
        'tekan h-11 flex-1',
        !julatSah && 'pointer-events-none opacity-50'">
                        <span class="ikon-tukar" :data-keadaan="keadaan.pematuhan">
                            <svg class="ikon i-sedia" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                            <svg class="ikon i-muat" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-opacity=".3" stroke-width="2" /><path d="M20 12a8 8 0 0 0-8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                            <svg class="ikon i-siap" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        </span>
                        <span aria-live="polite">{{ keadaan.pematuhan === 'muat' ? 'Menyediakan…' : keadaan.pematuhan === 'siap' ? 'Dimuat turun' : (pematuhan.format === 'pdf' ? 'Muat turun PDF' : 'Muat turun Excel (CSV)') }}</span>
                    </a>
                </div>
            </section>

            <!-- (b) Laporan harian -->
            <section v-if="papar !== 'pematuhan'" class="kad-kaca kad-masuk flex flex-col p-6" style="--tunda: 70ms">
                <h3 class="text-base font-bold text-gray-800 dark:text-gray-100">Laporan harian (LPB)</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Semua Laporan Pegawai Bertugas yang dihantar pada tarikh dipilih, dalam format Lampiran C (satu halaman bagi setiap laporan).</p>

                <fieldset class="mt-5">
                    <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">Bahagian</legend>
                    <div role="radiogroup" class="baris-cip mt-1.5">
                        <button type="button" role="radio" :aria-checked="harian.bahagian_id === ''" :class="cip(harian.bahagian_id === '')" @click="harian.bahagian_id = ''">Semua</button>
                        <button v-for="b in bahagians" :key="b.id" type="button" role="radio" :title="label(b)"
                            :aria-checked="harian.bahagian_id === b.id" :class="cip(harian.bahagian_id === b.id)" @click="harian.bahagian_id = b.id">{{ b.kod_bahagian }}</button>
                    </div>
                    <Transition name="pudar" mode="out-in">
                        <p :key="harian.bahagian_id" class="mt-1.5 truncate text-xs text-gray-500 dark:text-gray-400">{{ namaBahagian(harian.bahagian_id) }}</p>
                    </Transition>
                </fieldset>

                <fieldset class="mt-4">
                    <legend class="text-sm font-medium text-gray-700 dark:text-gray-300">Tarikh</legend>
                    <div class="mt-1.5 flex flex-wrap gap-2">
                        <button v-for="p in pratetapHarian" :key="p.n" type="button" :aria-pressed="harian.tarikh === hariDari(p.n)"
                            :class="cip(harian.tarikh === hariDari(p.n))" @click="harian.tarikh = hariDari(p.n)">{{ p.label }}</button>
                    </div>
                    <input v-model="harian.tarikh" type="date" :class="[input, 'mt-3']" aria-label="Tarikh laporan">
                    <Transition name="pudar" mode="out-in">
                        <p :key="harian.tarikh" class="mt-1.5 text-xs capitalize text-gray-500 dark:text-gray-400">{{ paparTarikh(harian.tarikh) }}</p>
                    </Transition>
                </fieldset>

                <div class="mt-auto pt-6">
                    <a :href="harian.tarikh ? pautan('harian', harian) : undefined" :aria-disabled="!harian.tarikh"
                        :class="['butang-merah tekan h-11 w-full', !harian.tarikh && 'pointer-events-none opacity-50']" @click="tanda('harian')">
                        <span class="ikon-tukar" :data-keadaan="keadaan.harian">
                            <svg class="ikon i-sedia" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
                            <svg class="ikon i-muat" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-opacity=".3" stroke-width="2" /><path d="M20 12a8 8 0 0 0-8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                            <svg class="ikon i-siap" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                        </span>
                        <span aria-live="polite">{{ keadaan.harian === 'muat' ? 'Menyediakan…' : keadaan.harian === 'siap' ? 'Dimuat turun' : 'Muat turun PDF' }}</span>
                    </a>
                </div>
            </section>
        </div>
    </section>
</template>

<style scoped>
/* Kad masuk berperingkat (sekali sahaja, transform/opacity sahaja) */
.kad-masuk { animation: kad-masuk .45s cubic-bezier(.32, .72, 0, 1) both; animation-delay: var(--tunda); }
@keyframes kad-masuk { from { opacity: 0; transform: translateY(10px); } }

/* Cip bahagian / pratetap: sasaran sentuh 40px, tekan mengecil */
.baris-cip { display: flex; flex-wrap: wrap; gap: 8px; }
.cip { flex: none; height: 40px; padding: 0 16px; border-radius: 999px; font-size: 14px; font-weight: 500;
    transition: background-color .18s, color .18s, box-shadow .18s, transform .12s ease-out; }
.cip:active { transform: scale(.96); }
.cip:focus-visible { outline: 2px solid #7C3AED; outline-offset: 2px; }
.cip-biasa { background: #F2F0F7; color: #4B4560; }
.cip-biasa:hover { background: #E8E4F2; }
.cip-aktif { background: #7A3FD1; color: #fff; box-shadow: 0 1px 2px rgba(28, 26, 34, .12); }
:global(.dark) .cip-biasa { background: rgba(255, 255, 255, .06); color: #C9C4D6; }
:global(.dark) .cip-biasa:hover { background: rgba(255, 255, 255, .1); }

/* Kawalan bersegmen PDF / Excel dengan penunjuk meluncur */
.segmen { position: relative; display: grid; grid-template-columns: 1fr 1fr; width: 156px; height: 44px; padding: 3px;
    border-radius: 999px; background: #F2F0F7; flex: none; }
:global(.dark) .segmen { background: rgba(255, 255, 255, .06); }
.segmen-penunjuk { position: absolute; top: 3px; bottom: 3px; left: 3px; width: calc(50% - 3px); border-radius: 999px;
    background: #fff; box-shadow: 0 1px 3px rgba(28, 26, 34, .12); transition: transform .32s cubic-bezier(.32, .72, 0, 1); }
:global(.dark) .segmen-penunjuk { background: #2A2738; }
.segmen-pilihan { position: relative; font-size: 14px; font-weight: 500; color: #6B6675; border-radius: 999px; transition: color .2s; }
.segmen-aktif { color: #5B21B6; font-weight: 600; }
:global(.dark) .segmen-aktif { color: #D4BFFF; }
.segmen-pilihan:focus-visible { outline: 2px solid #7C3AED; outline-offset: 2px; }

/* Butang: tekan mengecil */
.tekan:active { transform: scale(.97); }

/* Ikon bertukar (blur + skala), tiada pustaka animasi */
.ikon-tukar { position: relative; width: 20px; height: 20px; flex: none; }
.ikon { position: absolute; inset: 0; width: 20px; height: 20px; opacity: 0; transform: scale(.5); filter: blur(4px);
    transition: opacity .2s, transform .25s cubic-bezier(.32, .72, 0, 1), filter .2s; }
[data-keadaan="sedia"] .i-sedia, [data-keadaan="muat"] .i-muat, [data-keadaan="siap"] .i-siap { opacity: 1; transform: none; filter: none; }
[data-keadaan="muat"] .i-muat { animation: putar .8s linear infinite; }
@keyframes putar { to { transform: rotate(360deg); } }

/* Teks bertukar */
.pudar-enter-active, .pudar-leave-active { transition: opacity .15s ease; }
.pudar-enter-from, .pudar-leave-to { opacity: 0; }
.naik-enter-active, .naik-leave-active { transition: opacity .15s, transform .2s cubic-bezier(.32, .72, 0, 1); }
.naik-enter-from { opacity: 0; transform: translateY(6px); }
.naik-leave-to { opacity: 0; transform: translateY(-6px); }

/* Ralat julat: gegar sekali */
.gegar { border-color: #DC2626 !important; animation: gegar .3s; }
@keyframes gegar { 25% { transform: translateX(-3px); } 75% { transform: translateX(3px); } }

@media (prefers-reduced-motion: reduce) {
    .kad-masuk, .gegar, [data-keadaan="muat"] .i-muat { animation: none; }
    .segmen-penunjuk, .ikon, .cip, .naik-enter-active, .naik-leave-active { transition: opacity .15s; }
}
</style>
