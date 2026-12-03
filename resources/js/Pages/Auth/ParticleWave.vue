<script setup>
// Latar bergerak: medan partikel 3D yang beralun macam ombak, dalam warna ungu dan kuning brand.
// Diubah suai dari komponen particle-wave (21st.dev). Kanvas lutsinar, jadi foto di bawahnya kekal.
import { onBeforeUnmount, onMounted, ref } from 'vue'
import * as THREE from 'three'

const canvas = ref(null)
let cleanup = null

const VERTEX = `
attribute float scale;
uniform float uTime;
varying float vWave;
varying float vDepth;
void main() {
    vec3 p = position;
    float s = scale;
    float wave = (sin(p.x + uTime) * 0.5) + (cos(p.y + uTime) * 0.1) * 2.0;
    p.y += wave;
    p.x += (sin(p.y + uTime) * 0.5);
    s += wave;
    vWave = wave;
    vec4 mvPosition = modelViewMatrix * vec4(p, 1.0);
    vDepth = -mvPosition.z;
    gl_PointSize = s * 34.0 * (1.0 / -mvPosition.z);
    gl_Position = projectionMatrix * mvPosition;
}`

const FRAGMENT = `
uniform vec3 uPurple;
uniform vec3 uYellow;
varying float vWave;
varying float vDepth;
void main() {
    // Titik bulat dengan tepi lembut
    float d = length(gl_PointCoord - 0.5);
    if (d > 0.5) discard;
    float edge = smoothstep(0.5, 0.2, d);

    // Puncak ombak jadi kuning, lembah kekal ungu
    vec3 col = mix(uPurple, uYellow, smoothstep(0.2, 0.9, vWave));
    // Pudar ke arah jauh
    float fade = smoothstep(26.0, 6.0, vDepth);
    gl_FragColor = vec4(col, 0.95 * edge * fade);
}`

onMounted(() => {
    const el = canvas.value
    if (!el) return

    let renderer
    try {
        renderer = new THREE.WebGLRenderer({ canvas: el, antialias: true, alpha: true })
    } catch {
        return // tiada WebGL: latar biasa sahaja
    }
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5))
    renderer.setSize(window.innerWidth, window.innerHeight)
    renderer.setClearColor(0x000000, 0)

    const scene = new THREE.Scene()
    const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.01, 1000)
    camera.position.set(0, 6, 5)

    // Grid partikel
    const gap = 0.3
    const amountX = 200
    const amountY = 200
    const count = amountX * amountY
    const positions = new Float32Array(count * 3)
    const scales = new Float32Array(count)
    let i = 0
    let j = 0
    for (let ix = 0; ix < amountX; ix++) {
        for (let iy = 0; iy < amountY; iy++) {
            positions[i] = ix * gap - (amountX * gap) / 2
            positions[i + 1] = 0
            positions[i + 2] = iy * gap - (amountX * gap) / 2
            scales[j] = 1
            i += 3
            j++
        }
    }

    const geometry = new THREE.BufferGeometry()
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3))
    geometry.setAttribute('scale', new THREE.BufferAttribute(scales, 1))

    const material = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        vertexShader: VERTEX,
        fragmentShader: FRAGMENT,
        uniforms: {
            uTime: { value: 0 },
            uPurple: { value: new THREE.Color('#a78bfa') },
            uYellow: { value: new THREE.Color('#f5b70a') },
        },
    })

    const particles = new THREE.Points(geometry, material)
    scene.add(particles)
    camera.lookAt(scene.position)

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
    let frameId = 0
    const animate = () => {
        material.uniforms.uTime.value += 0.03
        renderer.render(scene, camera)
        frameId = requestAnimationFrame(animate)
    }
    if (reduceMotion) renderer.render(scene, camera)
    else animate()

    const onResize = () => {
        camera.aspect = window.innerWidth / window.innerHeight
        camera.updateProjectionMatrix()
        renderer.setSize(window.innerWidth, window.innerHeight)
    }
    window.addEventListener('resize', onResize)

    cleanup = () => {
        cancelAnimationFrame(frameId)
        window.removeEventListener('resize', onResize)
        scene.remove(particles)
        geometry.dispose()
        material.dispose()
        renderer.dispose()
    }
})

onBeforeUnmount(() => cleanup?.())
</script>

<template>
    <canvas ref="canvas" class="particle-wave" aria-hidden="true"></canvas>
</template>

<style scoped>
.particle-wave {
    position: fixed; inset: 0; z-index: 0; pointer-events: none;
    display: block; width: 100vw; height: 100vh;
}
</style>
