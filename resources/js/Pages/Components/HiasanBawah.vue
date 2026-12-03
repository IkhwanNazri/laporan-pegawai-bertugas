<script setup>
/**
 * Hiasan daun/bunga di bawah skrin mobile (sama seperti borang laporan mobile:
 * resources/views/dashboard/user-mobile.blade.php).
 * Tetap di bawah viewport, di belakang kandungan. Induk perlu kelas `isolate`.
 */
</script>

<template>
    <div aria-hidden="true" class="pointer-events-none fixed inset-x-0 bottom-0 -z-10 mx-auto h-[150px] max-w-md">
        <svg class="absolute bottom-0 left-0 h-[120px] w-[110px]" viewBox="0 0 110 120">
            <path d="M-10 120 C 0 70, 30 50, 62 58 C 50 86, 24 110, -10 120 Z" fill="#fcd34d" fill-opacity="0.55" />
            <path d="M-6 96 C 6 66, 22 50, 40 44" fill="none" stroke="#fbbf24" stroke-opacity="0.5" stroke-width="1.5" />
        </svg>
        <svg class="absolute bottom-0 right-0 h-[150px] w-[130px]" viewBox="0 0 130 150">
            <path d="M140 40 C 96 40, 60 74, 58 126 C 100 124, 136 96, 140 40 Z" fill="#93c5fd" fill-opacity="0.55" />
            <path d="M140 92 C 108 92, 84 116, 82 150 L 140 150 Z" fill="#3b82f6" fill-opacity="0.35" />
            <path d="M136 46 C 104 66, 80 92, 64 122" fill="none" stroke="#60a5fa" stroke-opacity="0.6" stroke-width="1.5" />
            <path d="M30 150 C 34 128, 50 116, 70 114 C 66 134, 52 146, 30 150 Z" fill="#fcd34d" fill-opacity="0.6" />
        </svg>
    </div>
</template>
