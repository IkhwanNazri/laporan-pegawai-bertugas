<script setup>
import { ref } from 'vue'

const props = defineProps({
    active: {
        type: Boolean,
        default: false,
    },

    label: {
        type: String,
        required: true,
    },

    shortLabel: {
        type: String,
        default: null,
    },

    open: {
        type: Boolean,
        default: true,
    },
})

// Buka secara automatik jika salah satu sub-menu sedang aktif.
const dropdownOpen = ref(props.active)
</script>

<template>
    <div class="w-full">
        <button type="button" @click="dropdownOpen = !dropdownOpen" :aria-expanded="dropdownOpen" :class="[
            open
                ? 'flex-row px-4 py-2.5 rounded-full'
                : 'flex-col w-20 h-20 p-2 rounded-full justify-center text-center',
            active ? 'pil-aktif' : 'text-[#3A3556] dark:text-[#C9C4DE] hover:text-white',
        ]" class="relative overflow-hidden group flex items-center w-full transition-colors duration-300">

            <span v-if="!active" class="isian-kaca absolute left-0 top-0 h-full w-0 transition-all duration-300 ease-out group-hover:w-full"></span>

            <div class="relative z-10 flex items-center w-full" :class="!open && 'flex-col justify-center'">
                <div :class="[open ? 'w-6 h-6' : 'w-8 h-8 mx-auto mb-1', active ? 'text-white' : 'text-[#7C3AED] dark:text-[#A78BFA] group-hover:text-white']"
                    class="flex justify-center items-center transition-[transform,color] duration-200 group-hover:scale-110">
                    <slot name="icon" />
                </div>
                <span v-show="open" class="label-muncul mx-3 font-medium text-sm whitespace-nowrap flex-1 text-left">{{ label }}</span>
                <span v-show="!open" class="text-[10px] font-medium w-full block leading-tight">{{ shortLabel ?? label }}</span>
                <svg v-show="open" class="w-4 h-4 transition-transform duration-200"
                    :class="dropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7" />
                </svg>
            </div>
        </button>

        <div v-show="dropdownOpen && open" class="mt-1 space-y-0.5">
            <slot />
        </div>
    </div>
</template>

<style scoped>
/* Dipilih: pil ungu berkilat (gaya ikon) */
.pil-aktif {
    color: #fff;
    background: linear-gradient(145deg, #9F7AEA 0%, #7C3AED 45%, #5B21B6 100%);
    box-shadow: inset 0 -4px 10px rgba(0, 0, 0, .18), inset 0 2px 5px rgba(255, 255, 255, .5), 0 10px 20px -10px rgba(91, 33, 182, .8);
}
.pil-aktif::before {
    content: '';
    position: absolute;
    left: 8%;
    right: 8%;
    top: 2px;
    height: 42%;
    border-radius: 9999px;
    background: linear-gradient(180deg, rgba(255, 255, 255, .55), rgba(255, 255, 255, 0));
    pointer-events: none;
}
/* Hover: sama seperti butang dipilih (pil ungu berkilat), meluncur dari kiri */
.isian-kaca {
    background: linear-gradient(145deg, #9F7AEA 0%, #7C3AED 45%, #5B21B6 100%);
    box-shadow: inset 0 -4px 10px rgba(0, 0, 0, .18), inset 0 2px 5px rgba(255, 255, 255, .5);
}
.isian-kaca::before {
    content: '';
    position: absolute;
    left: 8%;
    right: 8%;
    top: 2px;
    height: 42%;
    border-radius: 9999px;
    background: linear-gradient(180deg, rgba(255, 255, 255, .55), rgba(255, 255, 255, 0));
}
.isian-merah {
    background: linear-gradient(145deg, #FB7185 0%, #E11D48 55%, #BE123C 100%);
    box-shadow: inset 0 -4px 10px rgba(0, 0, 0, .18), inset 0 2px 5px rgba(255, 255, 255, .45);
}
</style>
