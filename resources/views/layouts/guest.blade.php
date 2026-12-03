<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" type="image/png" href="{{ asset('asset/logo.PNG') }}">

        <title>Laporan Pegawai Bertugas</title>

        <style>
            /* @font-face { font-family: 'OpenSauceOne'; src: url('{{ asset('asset/fonts/OpenSauceOne-Regular.ttf') }}') format('truetype'); font-weight: 400; font-style: normal; font-display: swap; }
            @font-face { font-family: 'OpenSauceOne'; src: url('{{ asset('asset/fonts/OpenSauceOne-Medium.ttf') }}') format('truetype'); font-weight: 500; font-style: normal; font-display: swap; }
            @font-face { font-family: 'OpenSauceOne'; src: url('{{ asset('asset/fonts/OpenSauceOne-SemiBold.ttf') }}') format('truetype'); font-weight: 600; font-style: normal; font-display: swap; }
            @font-face { font-family: 'OpenSauceOne'; src: url('{{ asset('asset/fonts/OpenSauceOne-Bold.ttf') }}') format('truetype'); font-weight: 700; font-style: normal; font-display: swap; }
            @font-face { font-family: 'OpenSauceOne'; src: url('{{ asset('asset/fonts/OpenSauceOne-ExtraBold.ttf') }}') format('truetype'); font-weight: 800; font-style: normal; font-display: swap; } */

            body { font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif; }
            [x-cloak] { display: none !important; }

            /* Garisan sirip emas di penjuru (ikut fasad Blok F9) */
            .songket {
                position: absolute; width: 28rem; height: 28rem; pointer-events: none; z-index: 1;
                background: repeating-linear-gradient(to bottom, rgb(224 176 74 / .5) 0 1px, transparent 1px 10px);
            }
            .songket-tl { top: 0; left: 0;
                -webkit-mask-image: radial-gradient(circle at 0 0, #000 0%, transparent 65%);
                        mask-image: radial-gradient(circle at 0 0, #000 0%, transparent 65%); }
            .songket-br { bottom: 0; right: 0;
                -webkit-mask-image: radial-gradient(circle at 100% 100%, #000 0%, transparent 65%);
                        mask-image: radial-gradient(circle at 100% 100%, #000 0%, transparent 65%); }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="text-gray-900 antialiased bg-[#1a0838]">

        <div class="relative min-h-screen overflow-hidden">

            {{-- Background: gambar sebagai fallback, shader WebGL bergerak di atasnya --}}
            <img src="{{ asset('asset/background.jpg') }}" alt="" class="fixed inset-0 w-full h-full object-cover z-0">
            <canvas id="shader-bg" class="fixed inset-0 w-full h-full z-0 block" aria-hidden="true"></canvas>
            <div class="songket songket-tl" aria-hidden="true"></div>
            <div class="songket songket-br" aria-hidden="true"></div>

            @if ($attributes->has('bare'))
                <div class="relative z-10 min-h-screen">
                    {{ $slot }}
                </div>
            @else
                <div class="relative z-10 min-h-screen flex flex-col sm:justify-center items-center px-4 py-8">
                    <div class="w-full sm:max-w-xl bg-white/80 backdrop-blur-xl border border-white/60 shadow-2xl overflow-hidden rounded-3xl p-6">
                        {{ $slot }}
                    </div>
                </div>
            @endif
        </div>

        <script>
        (function () {
            const canvas = document.getElementById('shader-bg');
            const gl = canvas && canvas.getContext('webgl', { antialias: false, premultipliedAlpha: false });
            if (!gl) { if (canvas) canvas.remove(); return; } // kekal guna gambar background

            const vert = `attribute vec2 p; void main(){ gl_Position = vec4(p, 0.0, 1.0); }`;

            // Latar ungu dengan gelombang sutera, reben emas mengalir dan kerlipan cahaya
            const frag = `
                precision highp float;
                uniform vec2 uRes;
                uniform float uTime;

                // ---- Warna (RGB 0-1) ----
                const vec3 cDeep   = vec3(0.08, 0.02, 0.20);   // ungu paling gelap
                const vec3 cMid    = vec3(0.24, 0.07, 0.46);   // ungu
                const vec3 cBright = vec3(0.55, 0.27, 0.90);   // violet terang (kilauan sutera)
                const vec3 cGoldD  = vec3(0.72, 0.47, 0.13);   // emas gelap
                const vec3 cGoldL  = vec3(1.00, 0.88, 0.58);   // emas terang

                float hash(vec2 p) { return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }

                // Reben emas: garis teras tajam + cahaya lembut
                vec3 ribbon(vec2 uv, float y, float w, float glow, float shine) {
                    float d = abs(uv.y - y);
                    float core = smoothstep(w, w * 0.15, d);
                    float halo = exp(-d * glow);
                    vec3 gold = mix(cGoldD, cGoldL, shine);
                    return gold * (core * 0.95 + halo * 0.35);
                }

                void main() {
                    vec2 uv = gl_FragCoord.xy / uRes;   // 0..1, y dari bawah
                    float asp = uRes.x / uRes.y;
                    vec2 p = vec2(uv.x * asp, uv.y);
                    float t = uTime;

                    // Latar asas
                    vec3 col = mix(cDeep, cMid, smoothstep(-0.1, 1.1, uv.y * 0.7 + (1.0 - uv.x) * 0.25));
                    col = mix(col, cMid * 1.15, 0.35 * smoothstep(0.3, 1.0, uv.x) * smoothstep(0.0, 0.8, uv.y));

                    // Gelombang sutera ungu
                    for (int i = 0; i < 5; i++) {
                        float fi = float(i);
                        float y = 0.12 + fi * 0.19
                                + 0.07 * sin(p.x * 1.6 + t * 0.22 + fi * 1.3)
                                + 0.035 * sin(p.x * 3.7 - t * 0.17 + fi * 2.1);
                        float d = uv.y - y;
                        float sheen = exp(-abs(d) * (9.0 + fi * 2.0)) * (d > 0.0 ? 1.0 : 0.45);
                        col += cBright * sheen * (0.10 + 0.04 * sin(t * 0.3 + fi));
                        col *= 1.0 - 0.06 * smoothstep(0.0, 0.08, -d) * smoothstep(0.25, 0.0, -d);
                    }

                    // Reben emas bawah-kiri (menyapu ke kanan)
                    float x = uv.x;
                    float yA = 0.30 - 0.32 * x + 0.06 * sin(x * 3.2 + t * 0.35) + 0.02 * sin(x * 7.0 - t * 0.5);
                    float wA = mix(0.050, 0.004, smoothstep(0.0, 0.85, x));
                    float shineA = 0.5 + 0.5 * sin(x * 9.0 - t * 1.2);
                    col += ribbon(uv, yA, wA, 22.0, shineA) * smoothstep(0.95, 0.55, x);

                    // Reben emas halus kedua (selari, lebih nipis)
                    float yB = yA - 0.045 + 0.015 * sin(x * 5.0 + t * 0.6);
                    col += ribbon(uv, yB, 0.004, 60.0, 0.6) * 0.55 * smoothstep(0.85, 0.2, x);

                    // Reben emas atas-kiri
                    float yC = 0.80 + 0.30 * x * x * 4.0 + 0.025 * sin(x * 6.0 + t * 0.4);
                    col += ribbon(uv, yC, 0.006, 40.0, 0.5 + 0.5 * sin(x * 14.0 + t)) * 0.8 * smoothstep(0.35, 0.05, x);

                    // Reben emas bawah-kanan
                    float xr = 1.0 - uv.x;
                    float yD = 0.02 + 0.55 * xr * xr * 3.0 + 0.02 * sin(xr * 8.0 - t * 0.45);
                    col += ribbon(uv, yD, 0.009, 30.0, 0.5 + 0.5 * sin(xr * 11.0 - t * 0.9)) * smoothstep(0.45, 0.05, xr);

                    // Kerlipan cahaya halus
                    vec2 g = p * 38.0 + vec2(0.0, t * 0.6);
                    vec2 cell = floor(g);
                    float h = hash(cell);
                    if (h > 0.965) {
                        vec2 c = fract(g) - 0.5 - (vec2(hash(cell + 1.7), hash(cell + 3.1)) - 0.5) * 0.6;
                        float tw = 0.5 + 0.5 * sin(t * (1.5 + h * 3.0) + h * 40.0);
                        col += cGoldL * smoothstep(0.08, 0.0, length(c)) * tw * 0.7;
                    }

                    // Vignette
                    vec2 v = uv - 0.5;
                    col *= 1.0 - 0.45 * dot(v, v) * 1.6;

                    gl_FragColor = vec4(col, 1.0);
                }`;

            function compile(type, src) {
                const s = gl.createShader(type);
                gl.shaderSource(s, src);
                gl.compileShader(s);
                if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) { console.error(gl.getShaderInfoLog(s)); return null; }
                return s;
            }
            const vs = compile(gl.VERTEX_SHADER, vert), fs = compile(gl.FRAGMENT_SHADER, frag);
            if (!vs || !fs) { canvas.remove(); return; }
            const prog = gl.createProgram();
            gl.attachShader(prog, vs); gl.attachShader(prog, fs); gl.linkProgram(prog);
            if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) { console.error(gl.getProgramInfoLog(prog)); canvas.remove(); return; }
            gl.useProgram(prog);

            const buf = gl.createBuffer();
            gl.bindBuffer(gl.ARRAY_BUFFER, buf);
            gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1,-1, 1,-1, -1,1, -1,1, 1,-1, 1,1]), gl.STATIC_DRAW);
            const loc = gl.getAttribLocation(prog, 'p');
            gl.enableVertexAttribArray(loc);
            gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);

            const uRes = gl.getUniformLocation(prog, 'uRes');
            const uTime = gl.getUniformLocation(prog, 'uTime');

            function resize() {
                const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
                canvas.width = Math.round(canvas.clientWidth * dpr);
                canvas.height = Math.round(canvas.clientHeight * dpr);
                gl.viewport(0, 0, canvas.width, canvas.height);
            }
            window.addEventListener('resize', resize);
            resize();

            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const start = performance.now();
            function frame(now) {
                gl.uniform2f(uRes, canvas.width, canvas.height);
                gl.uniform1f(uTime, reduce ? 8.0 : (now - start) / 1000);
                gl.drawArrays(gl.TRIANGLES, 0, 6);
                if (!reduce) requestAnimationFrame(frame);
            }
            requestAnimationFrame(frame);
        })();
        </script>
    </body>
</html>
