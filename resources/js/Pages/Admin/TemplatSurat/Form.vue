<script setup>
/**
 * Borang templat surat lantikan + pratonton surat secara langsung.
 * Kandungan: perenggan dipisahkan dengan baris kosong. Perenggan pertama tanpa nombor,
 * seterusnya dinomborkan 2, 3, ... seperti surat rasmi kerajaan.
 */
import { computed, ref, watch } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'

const props = defineProps({
    templat: Object, pemegang: Object, pemegangKhas: { type: Object, default: () => ({}) }, contoh: Object, jenisLantikan: Object,
    asas: { type: String, default: '/admin/surat-lantikan' }, // /admin/surat-lantikan | /ppkj/templat-surat
    ppkj: { type: Boolean, default: false }, // PPKJ: templat PKA bahagian sendiri; no. rujukan diisi Admin
})

// Pemegang tempat khas jenis lain (cth. {aras} khas PKA) dilumpuhkan
const bolehGuna = (k) => !props.pemegangKhas[k] || props.pemegangKhas[k].includes(form.jenis)
const labelKhas = (k) => props.pemegangKhas[k] ? `Khas ${props.pemegangKhas[k].map(j => j.toUpperCase()).join(' / ')}` : ''
// Surat PKA: penandatangan = PPKJ bahagian pegawai (diisi automatik semasa surat dijana)
const gunaPpkjBahagian = () => { form.penandatangan_nama = '{ppkj_nama}'; form.penandatangan_jawatan = '{ppkj_jawatan}' }

const form = useForm({
    nama: '',
    jenis: props.templat.jenis ?? 'pka',
    no_rujukan: props.templat.no_rujukan ?? '',
    tajuk: props.templat.tajuk ?? '',
    kandungan: props.templat.kandungan ?? '',
    penandatangan_nama: props.templat.penandatangan_nama ?? '',
    penandatangan_jawatan: props.templat.penandatangan_jawatan ?? '',
    penandatangan_bahagian: props.templat.penandatangan_bahagian ?? '',
    salinan_kepada: props.templat.salinan_kepada ?? '',
    akuan_penerimaan: props.templat.akuan_penerimaan ?? true,
    aktif: props.templat.aktif ?? false,
})

// Nama templat diisi automatik ikut jenis lantikan (tidak perlu ditaip)
watch(() => form.jenis, (j) => {
    form.nama = `Surat Lantikan ${j.toUpperCase()}${props.templat.bahagian ? ` (${props.templat.bahagian})` : ''}`
}, { immediate: true })
const baharu = !props.templat.id
const simpan = () => (baharu ? form.post(props.asas) : form.put(`${props.asas}/${props.templat.id}`))
// s.k.: satu penerima bagi setiap baris
const salinan = computed(() => form.salinan_kepada.split(/\n/).map(b => ganti(b.trim())).filter(Boolean))

// ---- Masukkan pemegang tempat pada kedudukan kursor ----
const medanAktif = ref('kandungan')
const rujukan = { kandungan: ref(null), tajuk: ref(null) }
const kandunganEl = rujukan.kandungan
const tajukEl = rujukan.tajuk
const masukkan = (kunci) => {
    const el = (medanAktif.value === 'tajuk' ? tajukEl : kandunganEl).value
    const medan = medanAktif.value === 'tajuk' ? 'tajuk' : 'kandungan'
    const teks = `{${kunci}}`
    if (!el) { form[medan] += teks; return }
    const [a, b] = [el.selectionStart ?? form[medan].length, el.selectionEnd ?? form[medan].length]
    form[medan] = form[medan].slice(0, a) + teks + form[medan].slice(b)
    requestAnimationFrame(() => { el.focus(); el.setSelectionRange(a + teks.length, a + teks.length) })
}

// ---- Pratonton langsung (data contoh) ----
const ganti = (t) => (t ?? '').replace(/\{(\w+)\}/g, (m, k) => props.contoh[form.jenis]?.[k] ?? m)
const nilai = computed(() => props.contoh[form.jenis] ?? {})
const perenggan = computed(() => form.kandungan.split(/\n\s*\n/).map(p => ganti(p.replace(/\s*\n\s*/g, ' ').trim())).filter(Boolean))

const logoJata = '/asset/emel/jata-negara.png'
const input = 'mt-1 block w-full rounded-xl border-white bg-white/80 text-sm shadow-sm focus:border-[#7C3AED] focus:ring-[#7C3AED]'
</script>

<template>
    <AppLayout :title="baharu ? 'Templat surat baharu' : 'Sunting templat surat'">
        <form @submit.prevent="simpan" class="grid xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] gap-5 pb-6">
            <!-- ================= BORANG ================= -->
            <div class="space-y-5 min-w-0">
                <section class="kad-kaca p-6 space-y-4">
                    <div class="grid sm:grid-cols-2 gap-4">
                        <label class="block text-sm font-medium text-gray-700 sm:col-span-2">Nama templat
                            <input :value="form.nama" type="text" :class="[input, 'bg-gray-50 text-gray-600 cursor-not-allowed']" readonly tabindex="-1" aria-readonly="true">
                            <span class="text-[11px] text-gray-400">Diisi automatik ikut jenis lantikan.</span>
                            <span v-if="form.errors.nama" class="text-xs text-red-600">{{ form.errors.nama }}</span>
                        </label>
                        <label class="block text-sm font-medium text-gray-700">Jenis lantikan
                            <select v-model="form.jenis" :class="input" :disabled="ppkj">
                                <option v-for="(label, k) in jenisLantikan" :key="k" :value="k">{{ label }}</option>
                            </select>
                            <span v-if="templat.bahagian" class="text-[11px] text-gray-500">Bahagian: {{ templat.bahagian }}</span>
                        </label>
                        <!-- Demo SPB 9/12/2026 perkara 2a: nombor fail rujukan diisi oleh Admin sahaja -->
                        <label class="block text-sm font-medium text-gray-700">No. fail rujukan
                            <input v-model="form.no_rujukan" type="text" :class="[input, ppkj && 'bg-gray-50 text-gray-500 cursor-not-allowed']"
                                :readonly="ppkj" :placeholder="ppkj ? 'Diisi oleh Admin' : 'cth. KPN.BKP.PA.100-1/7/1 (3)'">
                            <span v-if="ppkj" class="text-[11px] text-gray-500">Admin akan mengisi nombor fail rujukan. Templat digunakan selepas itu.</span>
                        </label>
                        <label class="block text-sm font-medium text-gray-700 sm:col-span-2">Tajuk (perkara)
                            <input ref="tajukEl" v-model="form.tajuk" type="text" :class="input" @focus="medanAktif = 'tajuk'" required>
                            <span v-if="form.errors.tajuk" class="text-xs text-red-600">{{ form.errors.tajuk }}</span>
                        </label>
                    </div>
                </section>

                <section class="kad-kaca p-6">
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <label for="kandungan" class="text-sm font-medium text-gray-700">Kandungan surat</label>
                        <p class="text-xs text-gray-500">Pisahkan perenggan dengan baris kosong. Perenggan pertama tanpa nombor; seterusnya 2, 3, ...</p>
                    </div>
                    <textarea id="kandungan" ref="kandunganEl" v-model="form.kandungan" rows="14" :class="[input, 'leading-6']" @focus="medanAktif = 'kandungan'" required></textarea>
                    <span v-if="form.errors.kandungan" class="text-xs text-red-600">{{ form.errors.kandungan }}</span>

                    <p class="mt-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Pemegang tempat (klik untuk masukkan ke {{ medanAktif === 'tajuk' ? 'tajuk' : 'kandungan' }})</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button v-for="(ket, k) in pemegang" :key="k" type="button" @click="masukkan(k)" :disabled="!bolehGuna(k)"
                            :title="bolehGuna(k) ? ket : `${ket} · ${labelKhas(k)} sahaja`"
                            class="px-2.5 py-1 rounded-lg bg-white/80 ring-1 ring-[#E4DAFF] text-xs font-mono text-[#5B21B6] hover:bg-[#EDE7FF] disabled:opacity-40 disabled:line-through disabled:cursor-not-allowed disabled:hover:bg-white/80">
                            {{ '{' + k + '}' }}<span v-if="labelKhas(k)" class="ml-1 font-sans text-[10px] text-gray-400 no-underline">{{ labelKhas(k) }}</span>
                        </button>
                    </div>
                </section>

                <section class="kad-kaca p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-gray-800">Penandatangan</p>
                        <button v-if="form.jenis === 'pka'" type="button" @click="gunaPpkjBahagian"
                            class="px-3 py-1.5 rounded-full ring-1 ring-[#E4DAFF] bg-white text-xs font-semibold text-[#5B21B6] hover:bg-[#EDE7FF]">
                            Guna PPKJ ikut bahagian pegawai
                        </button>
                    </div>
                    <p v-if="form.jenis === 'pka'" class="-mt-2 text-xs text-gray-500">{ppkj_nama} diganti dengan nama PPKJ bahagian pegawai semasa surat dijana.</p>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <label class="block text-sm font-medium text-gray-700">Nama
                            <input v-model="form.penandatangan_nama" type="text" :class="input" required>
                            <span v-if="form.errors.penandatangan_nama" class="text-xs text-red-600">{{ form.errors.penandatangan_nama }}</span>
                        </label>
                        <label class="block text-sm font-medium text-gray-700">Jawatan
                            <input v-model="form.penandatangan_jawatan" type="text" :class="input" required>
                        </label>
                        <label class="block text-sm font-medium text-gray-700 sm:col-span-2">Bahagian (pilihan)
                            <input v-model="form.penandatangan_bahagian" type="text" :class="input">
                        </label>
                    </div>
                    <!-- Demo SPB 9/12/2026 perkara 2c: salinan makluman -->
                    <label class="block text-sm font-medium text-gray-700">Salinan kepada (s.k.)
                        <textarea v-model="form.salinan_kepada" rows="4" :class="[input, 'leading-6']"
                            placeholder="Satu penerima bagi setiap baris, cth.&#10;Pegawai Keselamatan Jabatan&#10;Fail Peribadi Pegawai"></textarea>
                        <span class="text-[11px] text-gray-400">Satu penerima bagi setiap baris. Pemegang tempat seperti {bahagian} dibenarkan.</span>
                        <span v-if="form.errors.salinan_kepada" class="text-xs text-red-600">{{ form.errors.salinan_kepada }}</span>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="form.akuan_penerimaan" type="checkbox" class="rounded text-[#7C3AED] focus:ring-[#7C3AED]">
                        Sertakan ruangan <strong>Akuan Penerimaan Lantikan</strong> (untuk ditandatangani pegawai)
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="form.aktif" type="checkbox" class="rounded text-[#7C3AED] focus:ring-[#7C3AED]">
                        Jadikan templat <strong>aktif</strong> bagi lantikan {{ form.jenis.toUpperCase() }}<template v-if="ppkj"> bahagian anda</template>
                    </label>
                </section>

                <div class="flex items-center gap-3">
                    <button type="submit" :disabled="form.processing"
                        class="h-11 px-6 rounded-full bg-[#5B21B6] text-white text-sm font-semibold shadow hover:bg-[#4C1D95] disabled:opacity-50">Simpan templat</button>
                    <Link :href="asas" class="text-sm font-medium text-gray-600 hover:underline">Batal</Link>
                </div>
            </div>

            <!-- ================= PRATONTON ================= -->
            <aside class="min-w-0">
                <div class="xl:sticky xl:top-0">
                    <p class="mb-2 px-1 text-xs font-semibold text-gray-500 uppercase tracking-wider">Pratonton (data contoh)</p>
                    <div class="bg-white rounded-2xl shadow-[0_20px_50px_-30px_rgba(0,0,0,.5)] ring-1 ring-gray-200 px-10 py-9 text-[13px] leading-6 text-black font-[Arial,Helvetica,sans-serif] max-h-[calc(100dvh-11rem)] overflow-y-auto">
                        <div class="text-center">
                            <img :src="logoJata" alt="" class="mx-auto w-14">
                            <p class="mt-1 font-bold tracking-wide">KEMENTERIAN PERPADUAN NEGARA</p>
                        </div>
                        <div class="mt-2 border-t-2 border-b border-black h-[3px]"></div>
                        <div class="mt-3 flex justify-end">
                            <table class="text-[12.5px]">
                                <tbody>
                                    <tr v-if="form.no_rujukan || ppkj"><td class="pr-1.5">Ruj. Kami</td><td class="pr-1.5">:</td><td>{{ ganti(form.no_rujukan) || '(diisi oleh Admin)' }}</td></tr>
                                    <tr><td class="pr-1.5">Tarikh</td><td class="pr-1.5">:</td><td>{{ nilai.tarikh }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-4 font-bold uppercase leading-5">{{ nilai.nama }}<br>{{ nilai.jawatan }} ({{ nilai.gred }})<br>{{ nilai.bahagian }}<br>Kementerian Perpaduan Negara</p>
                        <p class="mt-4">Tuan/Puan,</p>
                        <p class="mt-3 font-bold uppercase">{{ ganti(form.tajuk) || 'TAJUK SURAT' }}</p>
                        <p v-for="(p, i) in perenggan" :key="i" class="mt-2.5 text-justify"><span v-if="i > 0" class="inline-block w-6">{{ i + 1 }}.</span>{{ p }}</p>
                        <p class="mt-4">Sekian, terima kasih.</p>
                        <p class="mt-3 font-bold">"MALAYSIA MADANI"</p>
                        <p class="font-bold">"BERKHIDMAT UNTUK NEGARA"</p>
                        <p class="mt-3">Saya yang menjalankan amanah,</p>
                        <p class="mt-8 leading-5"><strong>({{ (ganti(form.penandatangan_nama) || 'NAMA PENANDATANGAN').toUpperCase() }})</strong><br>{{ ganti(form.penandatangan_jawatan) }}<br><template v-if="form.penandatangan_bahagian">{{ ganti(form.penandatangan_bahagian) }}<br></template>Kementerian Perpaduan Negara</p>
                        <table v-if="salinan.length" class="mt-5 text-[12px]">
                            <tbody>
                                <tr v-for="(b, i) in salinan" :key="i">
                                    <td class="w-9 align-top">{{ i === 0 ? 's.k.' : '' }}</td>
                                    <td class="w-6 align-top">{{ salinan.length > 1 ? `${i + 1}.` : '' }}</td>
                                    <td>{{ b }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <div v-if="form.akuan_penerimaan" class="mt-6 pt-3 border-t border-dashed border-black">
                            <p class="font-bold">AKUAN PENERIMAAN LANTIKAN</p>
                            <p class="mt-1.5 text-justify">Saya, <strong>{{ nilai.nama }}</strong> (No. K/P: {{ nilai.no_kp }}) dengan ini menerima lantikan sebagai {{ nilai.peranan }} ({{ nilai.singkatan }}) dan akan melaksanakan tanggungjawab yang diamanahkan dengan sebaik-baiknya.</p>
                            <p class="mt-5 flex justify-between"><span>Tandatangan : ____________________</span><span>Tarikh : ______________</span></p>
                        </div>
                    </div>
                </div>
            </aside>
        </form>
    </AppLayout>
</template>
