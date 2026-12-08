<script setup>
import { computed, useId } from 'vue'

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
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
    // 'post' untuk tindakan seperti log keluar (hantar borang dengan CSRF).
    method: {
        type: String,
        default: 'get',
    },
    danger: {
        type: Boolean,
        default: false,
    },
})

const isPost = computed(() => props.method.toLowerCase() === 'post')
const formId = `sidebar-form-${useId()}`
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''

const warna = computed(() => {
    if (props.active) return 'bg-gradient-to-r from-purple-600 to-purple-400 text-white shadow-lg'
    if (props.danger) return 'bg-white/40 text-red-600 hover:text-white hover:shadow-inner hover:shadow-black/90'
    return 'bg-white/40 text-purple-800 hover:text-white hover:shadow-inner hover:shadow-black/90'
})
</script>

<template>
    <form v-if="isPost" :id="formId" :action="href" method="POST" class="hidden">
        <input type="hidden" name="_token" :value="csrfToken">
    </form>

    <component :is="isPost ? 'button' : 'a'" :href="isPost ? undefined : href" :type="isPost ? 'submit' : undefined"
        :form="isPost ? formId : undefined" :class="[
            open
                ? 'flex-row px-4 py-3 rounded-full'
                : 'flex-col w-20 h-20 p-2 rounded-full justify-center text-center',
            warna,
        ]" class="relative overflow-hidden group flex items-center text-left transition-colors duration-300">

        <span :class="danger ? 'bg-red-600' : ' bg-gradient-to-r from-blue-600 to-violet-800'"
            class="absolute left-0 top-0 h-full w-0 transition-all duration-300 ease-out group-hover:w-full shadow-inner shadow-white/60"></span>

        <div class="relative z-10 flex items-center w-full" :class="!open && 'flex-col justify-center'">

            <div :class="open
                ? 'w-6 h-6'
                : 'w-8 h-8 mx-auto mb-1'"
                class="flex justify-center items-center transition-transform duration-200 group-hover:scale-110">
                <slot />
            </div>

            <span v-show="open" class="mx-3 font-medium text-sm whitespace-nowrap">
                {{ label }}
            </span>

            <span v-show="!open" class="text-[10px] font-medium w-full block leading-tight">
                {{ shortLabel ?? label }}
            </span>

        </div>

    </component>
</template>
