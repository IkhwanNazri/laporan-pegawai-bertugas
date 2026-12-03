<script setup>
// Latar bergerak: grid ungu yang bergerak perlahan dan garis cahaya ungu-kuning yang
// menyapu melintang skrin (diubah suai dari komponen animated-background-lines, 21st.dev).
const lines = [
    { top: '10%', reverse: false },
    { top: '30%', reverse: true },
    { top: '50%', reverse: false },
    { top: '70%', reverse: true },
    { top: '90%', reverse: false },
]
</script>

<template>
    <div class="bg-lines" aria-hidden="true">
        <div class="grid-layer"></div>

        <div v-for="(line, i) in lines" :key="i" class="track" :style="{ top: line.top }">
            <div class="beam" :class="{ reverse: line.reverse }"></div>
        </div>
    </div>
</template>

<style scoped>
.bg-lines {
    position: fixed; inset: 0; z-index: 0; pointer-events: none; overflow: hidden;
}

/* Grid ungu, bergerak menyerong */
.grid-layer {
    position: absolute; inset: 0;
    background-image:
        linear-gradient(rgb(91 26 154 / .16) 1px, transparent 1px),
        linear-gradient(90deg, rgb(91 26 154 / .16) 1px, transparent 1px);
    background-size: 50px 50px;
    animation: grid-move 20s linear infinite;
}

/* Garis cahaya: ungu -> kuning -> ungu, menyapu dari kiri ke kanan (berselang arah) */
.track {
    position: absolute; left: 0; width: 100%; height: 3px; overflow: hidden;
}
.beam {
    position: absolute; inset: 0;
    background: linear-gradient(90deg, transparent 0%, #7c3aed 20%, #f5b70a 50%, #7c3aed 80%, transparent 100%);
    box-shadow: 0 0 12px rgb(124 58 237 / .5);
    animation: line-move 4s linear infinite;
}
.beam.reverse {
    animation-direction: reverse;
    animation-delay: 2s;
}

@keyframes grid-move {
    from { background-position: 0 0; }
    to { background-position: 50px 50px; }
}
@keyframes line-move {
    from { transform: translateX(-100%); }
    to { transform: translateX(100%); }
}

@media (prefers-reduced-motion: reduce) {
    .grid-layer, .beam { animation: none; }
}
</style>
