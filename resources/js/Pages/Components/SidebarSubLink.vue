<script setup>
import { Link } from '@inertiajs/vue3'
import { tandaKlikSidebar } from '../../composables/useLoadingSidebar.js'

defineProps({
    href: { type: String, required: true },
    active: { type: Boolean, default: false },
    label: { type: String, required: true },
})
</script>

<template>
    <Link :href="href" @click.capture="tandaKlikSidebar" :aria-current="active ? 'page' : undefined" class="block py-2 text-sm rounded-full transition-all duration-300" :class="active
        ? 'sublink-aktif font-semibold pl-4'
        : 'text-[#4A4566] dark:text-[#C9C4DE] hover:bg-[#F1ECFF] hover:pl-5 hover:text-[#5B21B6] hover:shadow-[inset_0_0_0_1px_#E4DAFF] dark:hover:bg-[#8B5CF6]/20 dark:hover:text-[#DDD6FE] dark:hover:shadow-[inset_0_0_0_1px_rgba(139,92,246,.35)]'">
        {{ label }}
    </Link>
</template>

<style scoped>
.sublink-aktif {
    color: #5B21B6;
    background: #F1ECFF;
    box-shadow: inset 0 0 0 1px #E4DAFF;
}
.dark .sublink-aktif {
    color: #DDD6FE;
    background: rgba(139, 92, 246, .18);
    box-shadow: inset 0 0 0 1px rgba(139, 92, 246, .35);
}
</style>
