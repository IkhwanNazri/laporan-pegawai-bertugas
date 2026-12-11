<script setup>
// Langkah A: cari pegawai di semua bahagian, atau pilih bahagian dahulu
import CipPegawai from './CipPegawai.vue'
import { useBorangJadual } from './useBorangJadual'

const {
    props, form, carian, carianAktif, hasilCarian, bahagianId, bahagianBuka, bukaBahagian,
    pegawaiDipilih, pegawaiUntuk, namaBahagian, namaPenuhBahagian,
} = useBorangJadual()

const tiadaEmel = (p) => (p.email ? '' : ' · Tiada e-mel')
const tajukHasilCarian = (p) => `${p.name} · ${namaBahagian(p.bahagian_id)} · ${p.gred}${tiadaEmel(p)}`
const tajukDalamBahagian = (p) => form.pegawai_nokp === p.nokp
    ? 'Tekan sekali lagi untuk nyahpilih'
    : `${p.name} · ${p.jawatan} · ${p.gred}${tiadaEmel(p)}`
</script>

<template>
    <div class="baris-baris">
        <!-- Carian (semua bahagian) -->
        <div class="sel py-2.5">
            <label class="cari">
                <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                </svg>
                <span class="sr-only">Cari pegawai</span>
                <input v-model="carian" type="search" placeholder="Cari nama pegawai di semua bahagian">
                <Transition name="pudar">
                    <span v-if="carianAktif" class="shrink-0 text-[12px] tabular-nums text-[#9A95A3]">{{
                        hasilCarian.length }} keputusan</span>
                </Transition>
            </label>
        </div>

        <div class="lipat buka">
            <div>
                <!-- Hasil carian -->
                <div v-if="carianAktif" role="radiogroup" aria-label="Hasil carian pegawai">
                    <div v-if="!hasilCarian.length" class="kosong">Tiada pegawai sepadan.</div>
                    <div class="cip-pegawai-kotak">
                        <CipPegawai v-for="(p, k) in hasilCarian" :key="p.nokp" :pegawai="p" :indeks="k"
                            :tajuk="tajukHasilCarian(p)" />
                    </div>
                </div>

                <!-- Bahagian: tekan, nama pegawai terus terbuka di bawahnya -->
                <div v-else>
                    <div class="cip-bhg-kotak" role="tablist" aria-label="Bahagian">
                        <button v-for="b in props.bahagians" :key="b.id" type="button" role="tab"
                            :aria-selected="bahagianBuka === b.id" :title="`${b.nama} (${b.bilangan} pegawai)`"
                            :class="['cip-bhg tekan', { aktif: bahagianBuka === b.id, ada: bahagianId === b.id && !!pegawaiDipilih }]"
                            @click="bukaBahagian(b.id)">
                            <span class="cip-bhg-titik" aria-hidden="true"></span>
                            {{ b.singkatan || b.nama }}
                        </button>
                    </div>

                    <Transition name="tukar-bhg" mode="out-in">
                        <div v-if="bahagianBuka" :key="bahagianBuka" class="bhg-pegawai" role="radiogroup"
                            :aria-label="`Pegawai ${namaPenuhBahagian(bahagianBuka)}`">
                            <p class="bhg-kepala">
                                <span class="truncate">{{ namaPenuhBahagian(bahagianBuka) }}</span>
                                <span class="shrink-0 tabular-nums">{{ pegawaiUntuk(bahagianBuka).length }}
                                    pegawai</span>
                            </p>
                            <div v-if="!pegawaiUntuk(bahagianBuka).length" class="kosong py-6">Tiada pegawai layak
                                dalam bahagian ini.</div>
                            <div class="cip-pegawai-kotak">
                                <CipPegawai v-for="(p, k) in pegawaiUntuk(bahagianBuka)" :key="p.nokp" :pegawai="p"
                                    :indeks="k" :tajuk="tajukDalamBahagian(p)" />
                            </div>
                        </div>
                        <div v-else key="kosong" class="kosong kosong-rapat">Pilih bahagian untuk melihat pegawai.
                        </div>
                    </Transition>
                </div>
            </div>
        </div>
    </div>
    <p v-if="pegawaiDipilih && !pegawaiDipilih.email" class="kaki text-[#B42318] dark:text-[#FCA5A5]">
        <span class="titik bg-[#B42318]"></span>Pegawai ini tiada e-mel dalam rekod personel. E-mel jadual tidak akan
        dihantar.
    </p>
</template>
