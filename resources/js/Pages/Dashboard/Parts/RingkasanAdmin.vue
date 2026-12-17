<script setup>
/**
 * Home Admin.
 *  - Liputan lantikan PKA / PPKJ (bar liputan bahagian + bar status surat)
 *  - Perlu tindakan
 *  - Peta aras bangunan: bahagian & PKA bagi setiap aras
 *  - Pengesahan surat terkini
 */
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps({ ringkasan: Object })

const peranan = computed(() => [
    { kunci: 'pka', label: 'PKA', nama: 'Pegawai Keselamatan Aras', href: '/admin/lantikan/pka' },
    { kunci: 'ppkj', label: 'PPKJ', nama: 'Penolong Pegawai Keselamatan Jabatan', href: '/admin/lantikan/ppkj' },
].map(p => {
    const d = props.ringkasan[p.kunci]
    const jumlahSurat = d.surat_belum + d.surat_menunggu + d.surat_disahkan
    const peratus = (n, dari) => (dari ? Math.round((n / dari) * 100) : 0)
    return {
        ...p,
        ...d,
        liputan: peratus(d.bahagian_ada, props.ringkasan.jumlahBahagian),
        segmen: [
            { label: 'Disahkan', bil: d.surat_disahkan, warna: 'bg-[#1F7A4D]', lebar: peratus(d.surat_disahkan, jumlahSurat) },
            { label: 'Menunggu pengesahan', bil: d.surat_menunggu, warna: 'bg-[#E09A1A]', lebar: peratus(d.surat_menunggu, jumlahSurat) },
            { label: 'Belum dihantar', bil: d.surat_belum, warna: 'bg-[#D9D5DF]', lebar: peratus(d.surat_belum, jumlahSurat) },
        ],
    }
}))

const tindakan = computed(() => {
    const r = props.ringkasan
    const senarai = []
    if (r.bahagianTiadaAras) senarai.push({
        ikon: 'aras', bil: r.bahagianTiadaAras, teks: 'bahagian belum ditetapkan aras',
        nota: 'PKA tidak nampak bahagian ini', href: '/admin/bahagian?aras=tiada',
    })
    if (r.pkaTiadaAras) senarai.push({
        ikon: 'pengguna', bil: r.pkaTiadaAras, teks: 'PKA belum lengkap aras / sayap',
        nota: 'Lantik semula dan pilih aras serta sayap', href: '/admin/lantikan/pka',
    })
    peranan.value.forEach(p => {
        if (p.surat_belum) senarai.push({
            ikon: 'surat', bil: p.surat_belum, teks: `${p.label} belum menerima surat lantikan`,
            nota: 'Muat naik di halaman lantikan', href: p.href,
        })
    })
    return senarai
})

</script>

<template>
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 pb-10 text-[#1C1A22]">

        <!-- ============ LIPUTAN LANTIKAN ============ -->
        <section class="xl:col-span-2 bg-white rounded-[10px] border border-[#E6E3EA] shadow-[0_1px_2px_rgba(28,26,34,.06)]">
            <header class="flex items-baseline justify-between px-6 pt-5">
                <h2 class="text-[16px] font-semibold">Liputan lantikan</h2>
                <p class="text-[12px] text-[#6B6675]">{{ ringkasan.jumlahBahagian }} bahagian keseluruhan</p>
            </header>

            <div class="grid md:grid-cols-2 md:divide-x divide-[#E6E3EA]">
                <div v-for="p in peranan" :key="p.kunci" class="px-6 py-5">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-[13px] text-[#6B6675]">
                            <span class="font-semibold text-[#5B2A86]">{{ p.label }}</span>
                            <span class="hidden sm:inline"> · {{ p.nama }}</span>
                        </p>
                        <Link :href="p.href" class="shrink-0 text-[12px] font-medium text-[#5B2A86] hover:underline">Urus</Link>
                    </div>

                    <!-- Bahagian yang ada lantikan -->
                    <p class="mt-3 flex items-baseline gap-1.5 tabular-nums">
                        <span class="text-[34px] font-semibold leading-none tracking-tight">{{ p.bahagian_ada }}</span>
                        <span class="text-[14px] text-[#6B6675]">/ {{ ringkasan.jumlahBahagian }} bahagian ada {{ p.label }}</span>
                    </p>
                    <div class="mt-3 h-1.5 rounded-full bg-[#EFEDF2] overflow-hidden" role="progressbar"
                        :aria-valuenow="p.liputan" aria-valuemin="0" aria-valuemax="100" :aria-label="`Liputan ${p.label}`">
                        <div class="h-full rounded-full bg-[#5B2A86] transition-[width] duration-500" :style="{ width: `${p.liputan}%` }"></div>
                    </div>
                    <p class="mt-1.5 text-[12px] text-[#6B6675] tabular-nums">{{ p.liputan }}% liputan · {{ p.jumlah }} pegawai dilantik</p>

                    <!-- Status surat lantikan -->
                    <p class="mt-5 text-[12px] font-medium text-[#6B6675]">Surat lantikan</p>
                    <div class="mt-2 flex h-2 rounded-full overflow-hidden bg-[#EFEDF2] gap-px">
                        <div v-for="s in p.segmen" v-show="s.bil" :key="s.label" :class="s.warna" :style="{ width: `${s.lebar}%` }" :title="`${s.label}: ${s.bil}`"></div>
                    </div>
                    <ul class="mt-2.5 space-y-1 text-[13px]">
                        <li v-for="s in p.segmen" :key="s.label" class="flex items-center gap-2">
                            <span :class="['w-2 h-2 rounded-full', s.warna]" aria-hidden="true"></span>
                            <span class="flex-1 text-[#6B6675]">{{ s.label }}</span>
                            <span class="tabular-nums font-medium">{{ s.bil }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- ============ PERLU TINDAKAN ============ -->
        <section class="bg-white rounded-[10px] border border-[#E6E3EA] shadow-[0_1px_2px_rgba(28,26,34,.06)] flex flex-col">
            <header class="flex items-center justify-between px-5 pt-5 pb-3">
                <h2 class="text-[16px] font-semibold">Perlu tindakan</h2>
                <span v-if="tindakan.length" class="min-w-6 h-6 px-2 inline-flex items-center justify-center rounded-full bg-[#FDF3DC] text-[12px] font-semibold text-[#9A6400] tabular-nums">{{ tindakan.length }}</span>
            </header>

            <ul v-if="tindakan.length" class="flex-1">
                <li v-for="t in tindakan" :key="t.teks" class="border-t border-[#EFEDF2] first:border-t-0">
                    <Link :href="t.href" class="group flex items-start gap-3 px-5 py-3.5 hover:bg-[#F7F6F9] focus-visible:bg-[#F7F6F9] focus-visible:outline-none">
                        <svg class="mt-0.5 w-5 h-5 shrink-0 text-[#9A6400]" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path v-if="t.ikon === 'aras'" stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" />
                            <path v-else-if="t.ikon === 'pengguna'" stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            <path v-else stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                        </svg>
                        <span class="flex-1 min-w-0">
                            <span class="block text-[14px] leading-5"><strong class="font-semibold tabular-nums">{{ t.bil }}</strong> {{ t.teks }}</span>
                            <span class="block text-[12px] text-[#6B6675] mt-0.5">{{ t.nota }}</span>
                        </span>
                        <svg class="mt-1 w-4 h-4 shrink-0 text-[#B5B0BD] group-hover:text-[#5B2A86] group-hover:translate-x-0.5 transition" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                        </svg>
                    </Link>
                </li>
            </ul>
            <div v-else class="flex-1 flex flex-col items-center justify-center px-5 pb-8 text-center">
                <svg class="w-8 h-8 text-[#1F7A4D]" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <p class="mt-2 text-[14px] font-medium">Semua beres</p>
                <p class="text-[12px] text-[#6B6675]">Tiada tindakan diperlukan buat masa ini.</p>
            </div>
        </section>

        <!-- ============ PETA ARAS ============ -->
        <section class="xl:col-span-2 bg-white rounded-[10px] border border-[#E6E3EA] shadow-[0_1px_2px_rgba(28,26,34,.06)]">
            <header class="flex flex-wrap items-baseline justify-between gap-2 px-6 pt-5 pb-3">
                <div>
                    <h2 class="text-[16px] font-semibold">Aras bangunan</h2>
                    <p class="text-[12px] text-[#6B6675]">PKA hanya menyemak bahagian di aras yang dijaganya.</p>
                </div>
                <Link href="/admin/bahagian" class="text-[12px] font-medium text-[#5B2A86] hover:underline">Tetapkan aras bahagian</Link>
            </header>

            <ol class="px-3 pb-3">
                <li v-for="a in ringkasan.aras" :key="a.aras"
                    class="grid grid-cols-[56px_1fr] sm:grid-cols-[56px_1fr_200px] items-center gap-x-4 gap-y-2 px-3 py-2.5 rounded-lg odd:bg-[#FAF9FB]">
                    <!-- Nombor aras -->
                    <div class="text-center">
                        <p class="text-[10px] font-medium uppercase tracking-wider text-[#6B6675]">Aras</p>
                        <p class="text-[22px] font-semibold leading-none tabular-nums">{{ a.aras }}</p>
                    </div>

                    <!-- Bahagian di aras ini -->
                    <div class="min-w-0">
                        <div v-if="a.bahagian.length" class="flex flex-wrap gap-1.5">
                            <span v-for="kod in a.bahagian" :key="kod"
                                class="px-2 py-0.5 rounded-md border border-[#DCCDEA] bg-[#F3EEF8] text-[12px] font-medium text-[#4A2270]">{{ kod }}</span>
                        </div>
                        <p v-else class="text-[13px] text-[#B5B0BD]">Tiada bahagian ditetapkan</p>
                    </div>

                    <!-- PKA aras ini -->
                    <div class="col-start-2 sm:col-start-auto flex items-center gap-2 text-[13px] min-w-0">
                        <template v-if="a.pka.length">
                            <span class="w-2 h-2 shrink-0 rounded-full bg-[#1F7A4D]" aria-hidden="true"></span>
                            <span class="truncate" :title="a.pka.join(', ')">{{ a.pka[0] }}<span v-if="a.pka.length > 1" class="text-[#6B6675]"> +{{ a.pka.length - 1 }}</span></span>
                        </template>
                        <template v-else-if="a.bahagian.length">
                            <span class="w-2 h-2 shrink-0 rounded-full bg-[#E09A1A]" aria-hidden="true"></span>
                            <Link href="/admin/lantikan/pka" class="text-[#9A6400] hover:underline">Tiada PKA, lantik</Link>
                        </template>
                        <span v-else class="text-[#B5B0BD]">—</span>
                    </div>
                </li>
            </ol>

            <Link v-if="ringkasan.bahagianTiadaAras" href="/admin/bahagian?aras=tiada"
                class="flex items-center justify-between gap-3 mx-6 mb-5 px-4 py-3 rounded-lg border border-dashed border-[#E3C27A] bg-[#FDF8EC] text-[13px] text-[#7A4F00] hover:bg-[#FDF3DC]">
                <span><strong class="tabular-nums">{{ ringkasan.bahagianTiadaAras }}</strong> bahagian belum diletakkan di mana-mana aras</span>
                <span class="font-medium">Tetapkan →</span>
            </Link>
        </section>

        <!-- ============ PENGESAHAN TERKINI ============ -->
        <section class="bg-white rounded-[10px] border border-[#E6E3EA] shadow-[0_1px_2px_rgba(28,26,34,.06)]">
            <header class="px-5 pt-5 pb-3">
                <h2 class="text-[16px] font-semibold">Pengesahan surat terkini</h2>
            </header>
            <ol v-if="ringkasan.pengesahanTerkini.length" class="px-5 pb-4">
                <li v-for="s in ringkasan.pengesahanTerkini" :key="s.id" class="relative pl-5 pb-4 last:pb-0 border-l border-[#E6E3EA] ml-1">
                    <span class="absolute -left-[5px] top-1 w-2.5 h-2.5 rounded-full bg-white border-2 border-[#1F7A4D]" aria-hidden="true"></span>
                    <p class="text-[14px] font-medium leading-5">{{ s.nama }}</p>
                    <p class="text-[12px] text-[#6B6675] tabular-nums">{{ s.jenis }} · {{ s.pada }}</p>
                    <a :href="s.url" class="text-[12px] font-medium text-[#5B2A86] hover:underline">Muat turun pengesahan</a>
                </li>
            </ol>
            <div v-else class="px-5 pb-8 pt-2 text-center">
                <svg class="mx-auto w-8 h-8 text-[#B5B0BD]" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                </svg>
                <p class="mt-2 text-[13px] text-[#6B6675]">Belum ada pengesahan.<br>Ia akan muncul di sini apabila PKA / PPKJ memuat naik surat yang ditandatangani.</p>
            </div>
        </section>
    </div>
</template>
