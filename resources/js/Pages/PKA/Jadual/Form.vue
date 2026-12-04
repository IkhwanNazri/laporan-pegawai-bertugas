<script setup>
/**
 * Borang jadual bertugas PKA (harian / mingguan).
 * 1. Pilih bahagian -> senarai pegawai bahagian itu (DB personel, bawah gred 48)
 * 2. Cari / susun / pilih pegawai -> bahagian & e-mel auto (tidak boleh diedit)
 * 3. Isi aras, tarikh & pegawai ganti (dari bahagian yang sama)
 */
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'

const props = defineProps({
    jenis: { type: String, default: 'harian' }, // 'harian' | 'mingguan'
    bahagians: { type: Array, default: () => [] }, // [{ id, nama, singkatan, bilangan }]
    pegawais: { type: Array, default: () => [] }, // [{ nokp, name, jawatan, gred, gred_no, bahagian_id, email }]
    senaraiAras: { type: Array, default: () => ['5', '6', '7', '8', '9', '10'] },
    gredDikecualikan: { type: Number, default: 48 }, // gred ini ke atas dikecualikan
    jadual: { type: Object, default: null }, // ada = mod edit
})

const isMingguan = props.jenis === 'mingguan'
const isEdit = !!props.jadual

const tabs = [
    { kunci: 'harian', label: 'Harian', href: '/pka/jadual/harian' },
    { kunci: 'mingguan', label: 'Mingguan', href: '/pka/jadual/mingguan' },
]

// ---------------- Tarikh ----------------
const toYmd = (d) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

const today = new Date()
const monday = new Date(today)
monday.setDate(today.getDate() + (today.getDay() === 0 ? -6 : 1 - today.getDay()))

const form = useForm({
    jenis: props.jenis,
    pegawai_nokp: props.jadual?.pegawai_nokp ?? '',
    pegawai_ganti_nokp: props.jadual?.pegawai_ganti_nokp ?? '',
    aras: props.jadual?.aras ?? '',
    tarikh: props.jadual?.tarikh ?? '',
    tarikh_mula: props.jadual?.tarikh_mula ?? '',
    tarikh_tamat: props.jadual?.tarikh_tamat ?? '',
    bulan: '',
    minggu: '',
    hantar_emel: true, // mod edit: hantar e-mel makluman kemas kini
})

// Auto isi tarikh tamat (+4 hari), bulan & minggu bila tarikh mula berubah
const onTarikhMula = () => {
    if (!form.tarikh_mula) return
    const mula = new Date(form.tarikh_mula)
    const tamat = new Date(mula)
    tamat.setDate(mula.getDate() + 4)

    form.tarikh_tamat = toYmd(tamat)
    form.bulan = form.tarikh_mula.slice(0, 7)
    form.minggu = `Minggu ${Math.min(Math.ceil(mula.getDate() / 7), 5)}`
}

if (isMingguan) {
    if (!form.tarikh_mula) form.tarikh_mula = toYmd(monday)
    const tamatAsal = form.tarikh_tamat
    onTarikhMula()
    if (isEdit && tamatAsal) form.tarikh_tamat = tamatAsal
}

// ---------------- Tapis, cari & susun pegawai ----------------
const bahagianId = ref(props.jadual?.bahagian_personel_id ?? '')
const carian = ref('')
const susunan = ref('nama_asc')
const hanyaAdaEmel = ref(false)
const bukaTapis = ref(false)
// Titik pada ikon tapis bila ada tetapan selain lalai
const tapisAktif = computed(() => susunan.value !== 'nama_asc' || hanyaAdaEmel.value)

const pilihanSusunan = [
    { kunci: 'nama_asc', label: 'Nama (A - Z)' },
    { kunci: 'nama_desc', label: 'Nama (Z - A)' },
    { kunci: 'gred_desc', label: 'Gred (tinggi - rendah)' },
    { kunci: 'gred_asc', label: 'Gred (rendah - tinggi)' },
]

const bandingkan = {
    nama_asc: (a, b) => a.name.localeCompare(b.name),
    nama_desc: (a, b) => b.name.localeCompare(a.name),
    gred_desc: (a, b) => (b.gred_no - a.gred_no) || a.name.localeCompare(b.name),
    gred_asc: (a, b) => (a.gred_no - b.gred_no) || a.name.localeCompare(b.name),
}

const bahagianDipilih = computed(() => props.bahagians.find(b => b.id === bahagianId.value) ?? null)

const pegawaiBahagian = computed(() =>
    bahagianId.value ? props.pegawais.filter(p => p.bahagian_id === bahagianId.value) : []
)

const senaraiPegawai = computed(() => {
    const kata = carian.value.trim().toLowerCase()
    return pegawaiBahagian.value
        .filter(p => !hanyaAdaEmel.value || p.email)
        .filter(p => !kata || [p.name, p.nokp, p.jawatan, p.gred].some(v => (v ?? '').toLowerCase().includes(kata)))
        .sort(bandingkan[susunan.value])
})

const pegawaiDipilih = computed(() => props.pegawais.find(p => p.nokp === form.pegawai_nokp) ?? null)

// Pegawai ganti: bahagian yang sama, tidak termasuk pegawai bertugas
const senaraiGanti = computed(() =>
    pegawaiBahagian.value.filter(p => p.nokp !== form.pegawai_nokp).sort(bandingkan[susunan.value])
)

// Tukar bahagian -> kosongkan pilihan lama
watch(bahagianId, () => {
    form.pegawai_nokp = ''
    form.pegawai_ganti_nokp = ''
    carian.value = ''
})
watch(() => form.pegawai_nokp, (nokp) => {
    if (form.pegawai_ganti_nokp === nokp) form.pegawai_ganti_nokp = ''
})

// Mod edit: pegawai asal mungkin tidak lagi layak (tidak aktif / gred melebihi had)
const pegawaiAsalTiada = isEdit && !!props.jadual?.pegawai_nokp && !props.pegawais.some(p => p.nokp === props.jadual.pegawai_nokp)

// Mod edit: tatal senarai ke pegawai yang sedang dipilih
onMounted(async () => {
    if (!isEdit) return
    await nextTick()
    document.querySelector('[role="radiogroup"] input:checked')?.closest('label')?.scrollIntoView({ block: 'center' })
})

const submit = () => isEdit ? form.put(`/pka/jadual/${props.jadual.id}`) : form.post('/pka/jadual')

const input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500'
const inputKunci = `${input} bg-gray-50 text-gray-600 cursor-not-allowed`
</script>

<template>
    <AppLayout :title="`${isEdit ? 'Edit ' : ''}Jadual Sistem Pegawai Bertugas (${isMingguan ? 'Mingguan' : 'Harian'})`">
        <!-- TAB -->
        <div v-if="!isEdit" class="flex gap-1 p-1 mb-4 bg-white rounded-xl border border-gray-100 shadow-sm w-fit" role="tablist">
            <Link v-for="t in tabs" :key="t.kunci" :href="t.href" role="tab" :aria-selected="t.kunci === jenis"
                :class="['px-5 py-2 text-sm font-semibold rounded-lg transition-colors',
                    t.kunci === jenis ? 'bg-purple-900 text-white shadow' : 'text-gray-600 hover:bg-purple-50 hover:text-purple-800']">
                Jadual {{ t.label }}
            </Link>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <div v-if="Object.keys(form.errors).length" class="p-4 mb-4 bg-red-100 border border-red-400 text-red-700 rounded-xl">
                <strong class="font-bold">Alamak! Ada masalah input:</strong>
                <ul class="mt-2 list-disc list-inside text-sm">
                    <li v-for="(msg, key) in form.errors" :key="key">{{ msg }}</li>
                </ul>
            </div>

            <div v-if="pegawaiAsalTiada" class="p-4 mb-4 bg-amber-50 border border-amber-300 text-amber-800 rounded-xl text-sm">
                Pegawai asal jadual ini tiada dalam senarai pegawai layak (tidak aktif, tiada rekod personel atau gred {{ gredDikecualikan }} ke atas).
                Sila pilih pegawai lain sebelum menyimpan.
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- 1. PILIH PEGAWAI -->
                <section>
                    <h3 class="text-sm font-bold text-purple-900 uppercase tracking-wide">1. Pilih Pegawai Bertugas</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Pilih bahagian dahulu. Hanya pegawai aktif bawah gred {{ gredDikecualikan }} dipaparkan (gred {{ gredDikecualikan }} ke atas dikecualikan).</p>

                    <div class="mt-3">
                        <label class="block text-sm font-medium text-gray-700">Bahagian</label>
                        <select v-model="bahagianId" :class="input">
                            <option value="">-- Pilih Bahagian --</option>
                            <option v-for="b in bahagians" :key="b.id" :value="b.id">
                                {{ b.nama }} ({{ b.bilangan }})
                            </option>
                        </select>
                    </div>

                    <!-- Senarai pegawai -->
                    <div class="mt-3 rounded-xl border border-gray-200">
                        <div class="flex items-center gap-3 px-3 py-2 bg-gray-50 border-b border-gray-200 rounded-t-xl text-xs text-gray-500">
                            <!-- Cari -->
                            <div class="relative flex-1 min-w-0">
                                <svg class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 size-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                </svg>
                                <input v-model="carian" type="search" :disabled="!bahagianId" aria-label="Cari pegawai"
                                    placeholder="Cari nama, No. KP, jawatan atau gred"
                                    class="w-full rounded-lg border-gray-300 bg-white py-1.5 pl-8 pr-3 text-sm shadow-sm focus:border-purple-500 focus:ring-purple-500 disabled:bg-gray-100 disabled:cursor-not-allowed">
                            </div>

                            <span class="hidden sm:inline shrink-0" v-if="bahagianDipilih">
                                <strong class="text-gray-700">{{ senaraiPegawai.length }}</strong> / {{ pegawaiBahagian.length }} pegawai
                            </span>

                            <!-- Ikon tapis: susunan & e-mel -->
                            <div class="relative shrink-0">
                                <button type="button" @click="bukaTapis = !bukaTapis" :disabled="!bahagianId"
                                    :aria-expanded="bukaTapis" aria-label="Tapis dan susun"
                                    :class="['relative grid size-8 place-items-center rounded-lg border transition-colors disabled:opacity-40 disabled:cursor-not-allowed',
                                        bukaTapis || tapisAktif ? 'border-purple-300 bg-purple-50 text-purple-800' : 'border-gray-300 bg-white text-gray-600 hover:bg-gray-100']">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 0 1-.659 1.591l-5.432 5.432a2.25 2.25 0 0 0-.659 1.591v2.927a2.25 2.25 0 0 1-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 0 0-.659-1.591L3.659 7.409A2.25 2.25 0 0 1 3 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0 1 12 3Z" />
                                    </svg>
                                    <span v-if="tapisAktif" class="absolute -right-1 -top-1 size-2.5 rounded-full bg-purple-600 ring-2 ring-gray-50"></span>
                                </button>

                                <div v-if="bukaTapis" class="fixed inset-0 z-30" @click="bukaTapis = false"></div>
                                <div v-if="bukaTapis"
                                    class="absolute right-0 top-full z-40 mt-2 w-56 rounded-xl border border-gray-200 bg-white p-2 shadow-lg">
                                    <p class="px-2 pb-1 pt-1 text-[11px] font-semibold uppercase tracking-wide text-gray-400">Susun</p>
                                    <button v-for="s in pilihanSusunan" :key="s.kunci" type="button"
                                        @click="susunan = s.kunci; bukaTapis = false"
                                        :class="['flex w-full items-center justify-between rounded-lg px-2 py-1.5 text-left text-sm',
                                            susunan === s.kunci ? 'bg-purple-50 font-semibold text-purple-900' : 'text-gray-700 hover:bg-gray-50']">
                                        {{ s.label }}
                                        <span v-if="susunan === s.kunci" aria-hidden="true">✓</span>
                                    </button>
                                    <div class="my-2 border-t border-gray-100"></div>
                                    <label class="flex cursor-pointer select-none items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                                        <input v-model="hanyaAdaEmel" type="checkbox" class="rounded border-gray-300 text-purple-700 focus:ring-purple-500">
                                        Ada e-mel sahaja
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="max-h-72 overflow-y-auto divide-y divide-gray-100" role="radiogroup" aria-label="Pegawai bertugas">
                            <div v-if="!bahagianDipilih" class="p-8 text-center text-sm text-gray-400">
                                Sila pilih bahagian untuk melihat senarai pegawai.
                            </div>
                            <div v-else-if="!senaraiPegawai.length" class="p-8 text-center text-sm text-gray-400">
                                Tiada pegawai sepadan dengan carian.
                            </div>

                            <label v-for="p in senaraiPegawai" :key="p.nokp"
                                :class="['flex items-center gap-3 px-4 py-2.5 cursor-pointer transition-colors',
                                    form.pegawai_nokp === p.nokp ? 'bg-purple-50' : 'hover:bg-gray-50']">
                                <input v-model="form.pegawai_nokp" type="radio" name="pegawai" :value="p.nokp"
                                    class="border-gray-300 text-purple-700 focus:ring-purple-500">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm truncate" :class="form.pegawai_nokp === p.nokp ? 'font-bold text-purple-900' : 'font-medium text-gray-800'">
                                        {{ p.name }}
                                    </span>
                                    <span class="block text-xs text-gray-500 truncate">{{ p.jawatan }}</span>
                                </span>
                                <span v-if="!p.email" class="shrink-0 text-[10px] font-semibold text-red-600 bg-red-50 px-2 py-0.5 rounded-full">Tiada e-mel</span>
                                <span class="shrink-0 text-xs font-semibold text-purple-800 bg-purple-100 px-2 py-0.5 rounded-full">{{ p.gred }}</span>
                            </label>
                        </div>
                    </div>

                    <!-- Maklumat auto (tidak boleh diedit) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Bahagian / Unit</label>
                            <input type="text" disabled :value="pegawaiDipilih ? bahagianDipilih?.nama : ''"
                                placeholder="Auto mengikut pegawai dipilih" :class="inputKunci">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">E-mel</label>
                            <input type="email" disabled :value="pegawaiDipilih?.email ?? ''"
                                placeholder="Auto mengikut pegawai dipilih" :class="inputKunci">
                            <p v-if="pegawaiDipilih && !pegawaiDipilih.email" class="mt-1 text-xs text-red-600">
                                Pegawai ini tiada e-mel dalam rekod personel — e-mel jadual tidak akan dihantar.
                            </p>
                        </div>
                    </div>
                </section>

                <!-- 2. BUTIRAN TUGAS -->
                <section class="pt-5 border-t border-gray-100 space-y-4">
                    <h3 class="text-sm font-bold text-purple-900 uppercase tracking-wide">2. Butiran Tugas</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Aras</label>
                            <select v-model="form.aras" :class="input" required>
                                <option value="">-- Pilih Aras --</option>
                                <option v-for="a in senaraiAras" :key="a" :value="a">Aras {{ a }}</option>
                            </select>
                        </div>

                        <!-- HARIAN -->
                        <div v-if="!isMingguan">
                            <label class="block text-sm font-medium text-gray-700">Tarikh Tugas</label>
                            <input v-model="form.tarikh" type="date" :class="input" required>
                        </div>
                    </div>

                    <!-- MINGGUAN -->
                    <template v-if="isMingguan">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Bulan & Tahun</label>
                                <input v-model="form.bulan" type="month" :class="input" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Minggu Bertugas</label>
                                <select v-model="form.minggu" :class="[input, 'bg-gray-50']" required>
                                    <option value="">-- Pilih Minggu --</option>
                                    <option v-for="n in 5" :key="n" :value="`Minggu ${n}`">Minggu {{ n }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Tarikh Mula (Isnin)</label>
                                <input v-model="form.tarikh_mula" @change="onTarikhMula" type="date" :class="input" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Tarikh Tamat (Jumaat)</label>
                                <input v-model="form.tarikh_tamat" type="date" :class="[input, 'bg-gray-50']" required>
                            </div>
                        </div>
                    </template>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Pegawai Ganti (Pilihan)</label>
                        <select v-model="form.pegawai_ganti_nokp" :disabled="!bahagianId" :class="[input, !bahagianId && 'bg-gray-50']">
                            <option value="">{{ bahagianId ? '-- Tiada --' : '-- Pilih bahagian dahulu --' }}</option>
                            <option v-for="p in senaraiGanti" :key="p.nokp" :value="p.nokp">{{ p.name }} ({{ p.gred }})</option>
                        </select>
                    </div>
                </section>

                <label v-if="isEdit" class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer select-none">
                    <input v-model="form.hantar_emel" type="checkbox" class="rounded border-gray-300 text-purple-700 focus:ring-purple-500">
                    Hantar e-mel makluman kemas kini kepada pegawai
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <Link href="/pka/jadual" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg">Batal</Link>
                    <button type="submit" :disabled="form.processing || !form.pegawai_nokp"
                        class="px-4 py-2 bg-purple-900 text-white rounded-lg hover:bg-purple-800 disabled:opacity-50">
                        {{ form.processing ? 'Menyimpan...' : isEdit ? 'Kemas Kini Jadual' : `Simpan Jadual ${isMingguan ? 'Mingguan' : 'Harian'}` }}
                    </button>
                </div>
            </form>

            <span class="text-black text-lg font-medium">Jadual disediakan oleh: Pegawai Keselamatan Aras (PKA)</span>
        </div>
    </AppLayout>
</template>
