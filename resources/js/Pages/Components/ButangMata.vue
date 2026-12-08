<script setup>
// Butang ikon mata untuk tunjuk / sembunyi kata laluan
defineProps({ tunjuk: { type: Boolean, default: false } })
defineEmits(['togol'])
</script>

<template>
    <button type="button" @click.prevent="$emit('togol')"
        :aria-label="tunjuk ? 'Sembunyikan kata laluan' : 'Tunjukkan kata laluan'"
        class="shrink-0 rounded-md p-1 text-[#8a97ad] hover:text-[#1a5fd6] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1a5fd6]">
        <svg v-if="!tunjuk" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
            <circle cx="12" cy="12" r="3" />
        </svg>
        <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M9.9 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6" />
        </svg>
    </button>
</template>
