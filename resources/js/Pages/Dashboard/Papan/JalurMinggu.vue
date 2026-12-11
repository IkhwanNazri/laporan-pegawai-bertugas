<script setup>
/**
 * Jalur minggu (Isnin - Ahad) untuk kad gelap "Tugasan minggu ini".
 * Setiap hari = jubin kecil (hari, tarikh, titik tugasan). Klik hari untuk lihat senarai tugasan.
 * acara: [{ id, tarikh: 'Y-m-d', tajuk, sub, jenis, status }]
 */
import { computed, ref } from 'vue'

const props = defineProps({ acara: { type: Array, default: () => [] } })

const HARI = ['Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab', 'Ahd']
const kunci = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const kini = new Date(); kini.setHours(0, 0, 0, 0)
const kunciKini = kunci(kini)

const hari = computed(() => {
    const isnin = new Date(kini); isnin.setDate(kini.getDate() - ((kini.getDay() + 6) % 7))
    return HARI.map((label, i) => {
        const d = new Date(isnin); d.setDate(isnin.getDate() + i)
        const k = kunci(d)
        const senarai = props.acara.filter(a => a.tarikh === k)
        return { k, label, tarikh: d.getDate(), senarai, keadaan: k < kunciKini ? 'lepas' : k === kunciKini ? 'kini' : 'datang' }
    })
})

const dipilih = ref(kunciKini)
const hariDipilih = computed(() => hari.value.find(h => h.k === dipilih.value) ?? hari.value[0])
const labelDipilih = computed(() => {
    const [y, m, d] = dipilih.value.split('-').map(Number)
    const teks = new Date(y, m - 1, d).toLocaleDateString('ms-MY', { weekday: 'long', day: 'numeric', month: 'long' })
    return dipilih.value === kunciKini ? `Hari ini · ${teks}` : teks
})
</script>

<template>
    <div>
        <!-- Jubin hari -->
        <div class="grid grid-cols-7 gap-2" role="tablist" aria-label="Hari dalam minggu ini">
            <button v-for="h in hari" :key="h.k" type="button" role="tab" :aria-selected="dipilih === h.k"
                :aria-label="`${h.label} ${h.tarikh}, ${h.senarai.length} tugasan`" @click="dipilih = h.k"
                :class="['jubin-hari relative flex flex-col items-center rounded-2xl pt-2.5 pb-3 transition-transform hover:-translate-y-0.5',
                    dipilih === h.k ? 'jubin-dipilih' : h.keadaan === 'kini' ? 'jubin-kini' : h.keadaan === 'lepas' ? 'jubin-lepas' : 'jubin-datang']">
                <span class="text-[11px] font-medium opacity-80">{{ h.label }}</span>
                <span class="mt-0.5 text-[22px] font-semibold leading-none tabular-nums">{{ h.tarikh }}</span>
                <span class="mt-2 flex h-1.5 items-center gap-1">
                    <span v-for="n in Math.min(h.senarai.length, 3)" :key="n"
                        :class="['w-1.5 h-1.5 rounded-full', dipilih === h.k ? 'bg-white dark:bg-[#1A1826]' : 'bg-[#FF6A00]']"></span>
                    <span v-if="!h.senarai.length" class="w-1.5 h-1.5 rounded-full bg-current opacity-20"></span>
                </span>
                <span v-if="h.senarai.length > 3" class="absolute -top-1.5 -right-1.5 min-w-5 h-5 px-1 grid place-items-center rounded-full bg-[#FF6A00] text-[10px] font-bold text-white shadow tabular-nums">{{ h.senarai.length }}</span>
            </button>
        </div>

        <!-- Senarai hari dipilih -->
        <div class="mt-4 rounded-2xl bg-[#2A2A2D]/80 ring-1 ring-white/15 p-3 shadow-[inset_0_1px_0_rgba(255,255,255,.08)]">
            <p class="text-[12px] font-medium text-white/75 capitalize">{{ labelDipilih }}</p>
            <ul v-if="hariDipilih.senarai.length" class="mt-2 space-y-1.5 max-h-[118px] overflow-y-auto pr-1">
                <li v-for="a in hariDipilih.senarai" :key="a.id" class="flex items-center gap-2.5">
                    <span :class="['w-2 h-2 shrink-0 rounded-full', a.jenis === 'mingguan' ? 'bg-[#FFB27A]' : 'bg-[#FF6A00]']"></span>
                    <span class="flex-1 min-w-0 text-[13px] font-medium truncate">{{ a.tajuk }}</span>
                    <span class="shrink-0 text-[11px] text-white/55 truncate max-w-[45%]">{{ a.sub }}</span>
                </li>
            </ul>
            <p v-else class="mt-1 text-[13px] text-white/50">Tiada tugasan pada hari ini.</p>
        </div>
    </div>
</template>

<style scoped>
.jubin-hari { color: #fff; }
/* Jubin biasa: kelabu gelap dengan sorotan atas halus */
.jubin-lepas,
.jubin-datang {
    background: linear-gradient(180deg, #3A3A3D 0%, #29292C 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .10);
}
.jubin-lepas { color: rgba(255, 255, 255, .5); }
.jubin-kini {
    background: linear-gradient(180deg, #3A3A3D 0%, #29292C 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .10), inset 0 0 0 1.5px #FF6A00;
    color: #FF8A3D;
}
/* Dipilih: oren menyala dengan cahaya */
.jubin-dipilih {
    color: #fff;
    background: linear-gradient(180deg, #FF8A3D 0%, #FF6A00 50%, #D94E00 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .45), 0 12px 26px -8px rgba(255, 106, 0, .75);
}
</style>
