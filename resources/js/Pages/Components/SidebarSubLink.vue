<script setup>
defineProps({
    href: { type: String, required: true },
    active: { type: Boolean, default: false },
    label: { type: String, required: true },
})
</script>

<template>
    <a :href="href" class="block py-2 text-sm rounded-full transition-all duration-300" :class="active
        ? 'bg-purple-100 text-purple-900 font-semibold pl-4 shadow-lg'
        : 'text-purple-900 hover:bg-purple-200 hover:pl-5 hover:text-purple-900'">
        {{ label }}
    </a>
</template>
