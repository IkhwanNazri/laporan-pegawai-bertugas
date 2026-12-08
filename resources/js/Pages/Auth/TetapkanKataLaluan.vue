<script setup>
import { Head, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

const props = defineProps({
    nama: String,
    noIc: String,
    bahagian: { type: String, default: null },
    sudahAktif: Boolean,
    urlSimpan: String,
})

const logoUrl = '/asset/logo.PNG'

const form = useForm({ password: '', password_confirmation: '' })
const tunjuk = ref(false)

// Semakan langsung ikut peraturan pelayan: minimum 8 aksara, ada huruf dan nombor
const syarat = computed(() => [
    { teks: 'Sekurang-kurangnya 8 aksara', ok: form.password.length >= 8 },
    { teks: 'Ada huruf', ok: /[A-Za-z]/.test(form.password) },
    { teks: 'Ada nombor', ok: /\d/.test(form.password) },
    { teks: 'Pengesahan sepadan', ok: form.password !== '' && form.password === form.password_confirmation },
])

const noIcSorok = computed(() => props.noIc?.length > 8
    ? `${props.noIc.slice(0, 6)}-**-${props.noIc.slice(-4)}`
    : props.noIc)

const simpan = () => form.post(props.urlSimpan, { onFinish: () => form.reset() })

const input = 'mt-2 block w-full rounded-xl border-gray-300 px-4 py-3 shadow-sm focus:border-purple-500 focus:ring-purple-500'
</script>

<template>
    <Head :title="sudahAktif ? 'Tetapkan Semula Kata Laluan' : 'Aktifkan Akaun'" />

    <div class="min-h-screen bg-gradient-to-br from-blue-700 to-violet-900 flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-md rounded-3xl bg-white p-6 sm:p-8 shadow-2xl">
            <div class="flex items-center gap-3">
                <img :src="logoUrl" alt="Jata Negara" class="h-10 w-auto">
                <p class="text-sm font-semibold leading-tight text-[#2a0a5e]">Sistem Pegawai Bertugas<br>
                    <span class="font-normal text-slate-500">Kementerian Perpaduan Negara</span></p>
            </div>

            <h1 class="mt-6 text-2xl font-bold text-[#2a0a5e]">
                {{ sudahAktif ? 'Tetapkan semula kata laluan' : 'Aktifkan akaun' }}
            </h1>

            <dl class="mt-4 rounded-2xl bg-slate-50 p-4 text-sm space-y-1">
                <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Nama</dt><dd class="font-semibold text-slate-900">{{ nama }}</dd></div>
                <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">No. KP</dt><dd class="text-slate-900 tabular-nums">{{ noIcSorok }}</dd></div>
                <div class="flex gap-2"><dt class="w-20 shrink-0 text-slate-500">Bahagian</dt><dd class="text-slate-900">{{ bahagian ?? '-' }}</dd></div>
            </dl>

            <form @submit.prevent="simpan" class="mt-6">
                <label for="password" class="block text-sm font-bold text-[#2a0a5e]">Kata laluan baharu</label>
                <input id="password" v-model="form.password" :type="tunjuk ? 'text' : 'password'" autocomplete="new-password" required autofocus :class="input">

                <label for="password_confirmation" class="mt-4 block text-sm font-bold text-[#2a0a5e]">Sahkan kata laluan</label>
                <input id="password_confirmation" v-model="form.password_confirmation" :type="tunjuk ? 'text' : 'password'" autocomplete="new-password" required :class="input">

                <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                    <input v-model="tunjuk" type="checkbox" class="rounded border-gray-300 text-purple-700 focus:ring-purple-500">
                    Tunjukkan kata laluan
                </label>

                <ul class="mt-4 space-y-1 text-sm">
                    <li v-for="s in syarat" :key="s.teks" :class="s.ok ? 'text-green-700' : 'text-slate-500'">
                        <span aria-hidden="true">{{ s.ok ? '✓' : '○' }}</span> {{ s.teks }}
                    </li>
                </ul>

                <p v-if="form.errors.password" class="mt-3 text-sm text-red-600">{{ form.errors.password }}</p>

                <button type="submit" :disabled="form.processing || syarat.some(s => !s.ok)"
                    class="mt-6 w-full py-3 rounded-full bg-gradient-to-r from-blue-600 to-violet-800 text-white font-bold hover:brightness-110 disabled:opacity-50 disabled:cursor-not-allowed">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan kata laluan' }}
                </button>
            </form>
        </div>
    </div>
</template>
