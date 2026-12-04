<script setup>
/**
 * Modal sahkan / maklum yang dikongsi (ganti confirm() & alert() pelayar).
 * Dipanggil melalui useSahkan() — lihat resources/js/composables/useSahkan.js.
 * Esc = batal, Enter = teruskan, klik latar = batal.
 */
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { jawab, modal } from '../../composables/useSahkan.js'

const butangUtama = ref(null)

const tekanKekunci = (e) => {
    if (!modal.buka) return
    if (e.key === 'Escape') { e.preventDefault(); jawab(false) }
    if (e.key === 'Enter') { e.preventDefault(); jawab(true) }
}

watch(() => modal.buka, async (buka) => {
    if (buka) {
        window.addEventListener('keydown', tekanKekunci)
        await nextTick()
        butangUtama.value?.focus()
    } else {
        window.removeEventListener('keydown', tekanKekunci)
    }
})
onBeforeUnmount(() => window.removeEventListener('keydown', tekanKekunci))
</script>

<template>
    <Teleport to="body">
        <Transition enter-active-class="transition duration-150 ease-out" enter-from-class="opacity-0"
            leave-active-class="transition duration-100 ease-in" leave-to-class="opacity-0">
            <div v-if="modal.buka" class="fixed inset-0 z-[90] flex items-end justify-center p-4 sm:items-center"
                role="presentation" @click.self="jawab(false)">
                <div class="absolute inset-0 bg-slate-900/40" aria-hidden="true" @click="jawab(false)"></div>

                <div role="alertdialog" aria-modal="true" aria-labelledby="modal-sahkan-tajuk"
                    :aria-describedby="modal.mesej ? 'modal-sahkan-mesej' : undefined"
                    class="modal-kad relative w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl ring-1 ring-black/5">
                    <h2 id="modal-sahkan-tajuk" class="text-[17px] font-semibold text-gray-900">{{ modal.tajuk }}</h2>
                    <p v-if="modal.mesej" id="modal-sahkan-mesej" class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-gray-600">
                        {{ modal.mesej }}
                    </p>

                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button v-if="!modal.maklumSahaja" type="button" @click="jawab(false)"
                            class="rounded-xl px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-gray-300">
                            {{ modal.batal }}
                        </button>
                        <button ref="butangUtama" type="button" @click="jawab(true)"
                            :class="['rounded-xl px-4 py-2.5 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2',
                                modal.bahaya ? 'bg-red-600 hover:bg-red-700 focus-visible:ring-red-500' : 'bg-purple-800 hover:bg-purple-900 focus-visible:ring-purple-600']">
                            {{ modal.butang }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.modal-kad { animation: naik 0.16s ease-out; }
@keyframes naik {
    from { transform: translateY(8px) scale(0.98); opacity: 0; }
    to { transform: none; opacity: 1; }
}
@media (prefers-reduced-motion: reduce) { .modal-kad { animation: none; } }
</style>
