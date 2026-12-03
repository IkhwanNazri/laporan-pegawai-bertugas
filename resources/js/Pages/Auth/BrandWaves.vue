<script setup>
// Gelombang ungu-kuning di bawah skrin dan penjuru kanan atas.
// Setiap gelombang beralun perlahan (morph laluan SVG) supaya latar terasa hidup.
</script>

<template>
    <!-- Bawah: sapuan ungu dari kiri, ungu + kuning naik di kanan, tengah terbuka -->
    <svg class="waves-bottom" viewBox="0 0 1440 240" preserveAspectRatio="none" aria-hidden="true">
        <defs>
            <linearGradient id="bw-left" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#6d28d9"/>
                <stop offset="1" stop-color="#3b0a7a"/>
            </linearGradient>
            <linearGradient id="bw-right" x1="0" y1="1" x2="1" y2="0">
                <stop offset="0" stop-color="#3b0a7a"/>
                <stop offset=".6" stop-color="#5b1a9a"/>
                <stop offset="1" stop-color="#7c3aed"/>
            </linearGradient>
        </defs>

        <!-- Kiri: garis kuning di atas sapuan ungu -->
        <path fill="#f5b70a">
            <animate attributeName="d" dur="12s" repeatCount="indefinite" calcMode="spline"
                     keySplines=".45 0 .55 1; .45 0 .55 1"
                     values="M0 96 C 150 126, 330 188, 600 240 L560 240 C 300 196, 140 142, 0 116 Z;
                             M0 108 C 160 134, 340 192, 620 240 L580 240 C 310 200, 150 150, 0 128 Z;
                             M0 96 C 150 126, 330 188, 600 240 L560 240 C 300 196, 140 142, 0 116 Z"/>
        </path>
        <path fill="url(#bw-left)">
            <animate attributeName="d" dur="12s" repeatCount="indefinite" calcMode="spline"
                     keySplines=".45 0 .55 1; .45 0 .55 1"
                     values="M0 118 C 140 144, 300 198, 560 240 L0 240 Z;
                             M0 130 C 150 152, 310 202, 580 240 L0 240 Z;
                             M0 118 C 140 144, 300 198, 560 240 L0 240 Z"/>
        </path>

        <!-- Kanan: kuning naik ke tepi, ungu menutup bahagian bawah -->
        <path fill="#f5b70a">
            <animate attributeName="d" dur="14s" repeatCount="indefinite" calcMode="spline"
                     keySplines=".45 0 .55 1; .45 0 .55 1"
                     values="M980 240 C 1200 226, 1360 150, 1440 52 L1440 240 Z;
                             M1000 240 C 1210 222, 1350 160, 1440 72 L1440 240 Z;
                             M980 240 C 1200 226, 1360 150, 1440 52 L1440 240 Z"/>
        </path>
        <path fill="url(#bw-right)">
            <animate attributeName="d" dur="10s" repeatCount="indefinite" calcMode="spline"
                     keySplines=".45 0 .55 1; .45 0 .55 1"
                     values="M620 240 C 900 236, 1200 206, 1440 128 L1440 240 Z;
                             M600 240 C 890 232, 1190 196, 1440 140 L1440 240 Z;
                             M620 240 C 900 236, 1200 206, 1440 128 L1440 240 Z"/>
        </path>
        <!-- Kilauan ungu muda di tepi atas gelombang kanan -->
        <path fill="none" stroke="#a78bfa" stroke-width="2" opacity=".6">
            <animate attributeName="d" dur="10s" repeatCount="indefinite" calcMode="spline"
                     keySplines=".45 0 .55 1; .45 0 .55 1"
                     values="M700 240 C 960 230, 1220 198, 1440 140;
                             M680 240 C 950 226, 1210 188, 1440 152;
                             M700 240 C 960 230, 1220 198, 1440 140"/>
        </path>
    </svg>

    <!-- Penjuru kanan atas -->
    <svg class="waves-top" viewBox="0 0 500 500" preserveAspectRatio="xMaxYMin meet" aria-hidden="true">
        <defs>
            <linearGradient id="bw-top" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#7c3aed"/>
                <stop offset="1" stop-color="#3b0a7a"/>
            </linearGradient>
        </defs>
        <path fill="#f5b70a">
            <animate attributeName="d" dur="13s" repeatCount="indefinite" calcMode="spline"
                     keySplines=".45 0 .55 1; .45 0 .55 1"
                     values="M150 0 C 210 90, 330 130, 400 230 C 440 290, 470 360, 500 410 V0 Z;
                             M170 0 C 225 80, 340 140, 410 238 C 448 296, 476 350, 500 390 V0 Z;
                             M150 0 C 210 90, 330 130, 400 230 C 440 290, 470 360, 500 410 V0 Z"/>
        </path>
        <path fill="url(#bw-top)">
            <animate attributeName="d" dur="10s" repeatCount="indefinite" calcMode="spline"
                     keySplines=".45 0 .55 1; .45 0 .55 1"
                     values="M240 0 C 290 70, 385 112, 438 196 C 468 244, 486 292, 500 330 V0 Z;
                             M256 0 C 302 64, 392 120, 444 204 C 472 250, 488 290, 500 314 V0 Z;
                             M240 0 C 290 70, 385 112, 438 196 C 468 244, 486 292, 500 330 V0 Z"/>
        </path>
        <path fill="#2e0a66" d="M370 0 C 404 52, 456 84, 500 140 V0 Z"/>
    </svg>
</template>

<style scoped>
.waves-bottom {
    position: fixed; left: 0; bottom: 0; z-index: 1; pointer-events: none;
    width: 100%; height: clamp(9rem, 32vh, 20rem);
}
.waves-top {
    position: fixed; top: 0; right: 0; z-index: 1; pointer-events: none;
    width: clamp(12rem, 32vw, 30rem); height: clamp(12rem, 32vw, 30rem);
}
</style>
