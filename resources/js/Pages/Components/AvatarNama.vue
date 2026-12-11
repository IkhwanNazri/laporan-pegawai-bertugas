<script setup>
/**
 * Avatar ikon rawak (tiada muat naik gambar, tiada tulisan).
 * Dijana dalam browser oleh DiceBear. "Rawak" tetapi tetap: seed yang sama
 * (ID / nama pengguna) sentiasa menghasilkan ikon yang sama.
 */
import { computed } from 'vue'
import { createAvatar } from '@dicebear/core'
import { thumbs } from '@dicebear/collection'

const props = defineProps({
    nama: { type: String, default: '' },
    seed: { type: [String, Number], default: null }, // ID pengguna lebih stabil daripada nama
    saiz: { type: String, default: 'md' }, // sm | md | lg | xl
})

const gambar = computed(() => createAvatar(thumbs, {
    seed: String(props.seed ?? props.nama ?? 'pengguna'),
    radius: 50,
    backgroundColor: ['8b5cf6', '6366f1', '0ea5e9', '14b8a6', 'ec4899', 'f59e0b', '10b981'],
    shapeColor: ['ede9fe', 'e0f2fe', 'fce7f3', 'fef3c7', 'd1fae5'],
}).toDataUri())

const SAIZ = {
    sm: 'size-8',
    md: 'size-10',
    lg: 'size-16',
    xl: 'size-[96px]',
}
</script>

<template>
    <img :src="gambar" :alt="`Avatar ${nama}`" :class="SAIZ[saiz] ?? SAIZ.md"
        class="inline-block shrink-0 rounded-full select-none" draggable="false">
</template>
