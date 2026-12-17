<script setup>
// Kad pratonton kanan: helaian slip + kemajuan pengisian
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import IkonSemak from './IkonSemak.vue'
import { useBorangJadual } from './useBorangJadual'

const {
    isMingguan, form, bahagianDipilih, pegawaiPapar, pegawaiGanti, tarikhPratonton, tarikhPentasPapar,
    sedangIntai, lengkap, semakan, bilLengkap,
} = useBorangJadual()

const pengguna = computed(() => usePage().props.auth?.user)
</script>

<template>
    <aside class="kad kad-pratonton masuk lg:sticky lg:top-4" :class="{ sedia: lengkap }" style="--tunda: 160ms">
        <div class="pentas">
            <span class="helai-belakang helai-1"></span>
            <span class="helai-belakang helai-2"></span>

            <div class="helai-depan" :class="{ intai: sedangIntai }">
                <Transition name="pudar"><span v-if="sedangIntai" class="lencana-intai">Pratonton</span></Transition>
                <!-- Blok tarikh + pegawai -->
                <div class="flex items-start gap-3">
                    <div class="blok-tarikh">
                        <Transition name="pudar" mode="out-in">
                            <div :key="tarikhPentasPapar?.hb ?? 'kosong'">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.08em] text-[var(--aksen)]">
                                    {{ tarikhPentasPapar?.hari ?? 'Hari' }}</p>
                                <p
                                    class="-mt-0.5 text-[30px] font-semibold leading-none tracking-[-0.04em] tabular-nums text-[#1C1A22]">
                                    {{ tarikhPentasPapar?.hb ?? '—' }}</p>
                                <p class="mt-0.5 text-[9px] font-medium text-[#9A95A3]">{{ tarikhPentasPapar?.bulan ??
                                    '' }}</p>
                            </div>
                        </Transition>
                    </div>
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <!-- Pegawai bertugas -->
                        <Transition name="pudar" mode="out-in">
                            <div :key="pegawaiPapar?.nokp || 'tiada'" class="syif">
                                <span class="syif-bar"></span>
                                <span class="min-w-0 flex-1">
                                    <span v-if="pegawaiPapar"
                                        class="block truncate text-[11px] font-semibold text-[#1C1A22]">{{
                                        pegawaiPapar.name }}</span>
                                    <span v-else class="block h-1.5 w-16 rounded-full bg-[#1C1A22]/20"></span>
                                    <span class="mt-0.5 block truncate text-[9px] text-[#9A95A3]">{{ pegawaiPapar ?
                                        `${pegawaiPapar.jawatan} · ${pegawaiPapar.gred}` : 'Pegawai bertugas' }}</span>
                                </span>
                            </div>
                        </Transition>
                        <!-- Pegawai ganti -->
                        <div class="syif syif-ganti">
                            <span class="syif-bar"></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-[11px] font-medium text-[#3A3546]">{{
                                    pegawaiGanti?.name ?? 'Tiada ganti' }}</span>
                                <span class="mt-0.5 block text-[9px] text-[#9A95A3]">Wakil / pegawai ganti</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Slip rasmi -->
                <dl class="slip mt-3">
                    <div>
                        <dt>Tarikh</dt>
                        <dd class="tabular-nums">{{ tarikhPratonton || '—' }}</dd>
                    </div>
                    <div v-if="isMingguan && form.minggu">
                        <dt>Minggu</dt>
                        <dd>{{ form.minggu }}</dd>
                    </div>
                    <div>
                        <dt>Aras</dt>
                        <dd>{{ form.aras || '—' }}</dd>
                    </div>
                    <div>
                        <dt>Bahagian</dt>
                        <dd class="min-w-0 truncate">{{ bahagianDipilih?.singkatan || bahagianDipilih?.nama || '—' }}
                        </dd>
                    </div>
                    <div>
                        <dt>E-mel</dt>
                        <dd class="min-w-0 truncate">{{ pegawaiPapar?.email || '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="isi">
            <p class="label"><span class="titik bg-[var(--aksen)]"></span>Pratonton</p>
            <h2 class="tajuk">Slip jadual {{ isMingguan ? 'mingguan' : 'harian' }}</h2>
            <p class="huraian">Dikemas kini serta-merta. Disediakan oleh {{ pengguna?.name ?? 'PKA' }}{{
                form.aras ? `, Aras ${form.aras}` : '' }}.</p>

            <!-- Kemajuan -->
            <div class="mt-4">
                <div class="flex items-center justify-between text-[12px]">
                    <span class="font-medium text-[#3A3546] dark:text-[#C9C4DE]">
                        <Transition name="pudar" mode="out-in"><span :key="lengkap">{{ lengkap ? 'Sedia disimpan' :
                            'Maklumat diperlukan' }}</span></Transition>
                    </span>
                    <span class="tabular-nums text-[#6B6675] dark:text-[#8F8AA8]">{{ bilLengkap }}/{{ semakan.length
                        }}</span>
                </div>
                <div class="trek mt-2" role="progressbar" :aria-valuenow="bilLengkap" aria-valuemin="0"
                    :aria-valuemax="semakan.length">
                    <span class="trek-isi" :style="{ transform: `scaleX(${bilLengkap / semakan.length})` }"></span>
                </div>
                <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5">
                    <li v-for="s in semakan" :key="s.label" class="cip" :class="{ ok: s.ok }">
                        <span class="cip-titik" aria-hidden="true"><IkonSemak /></span>
                        {{ s.label }}
                    </li>
                </ul>
            </div>
        </div>
    </aside>
</template>
