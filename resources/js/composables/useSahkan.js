import { reactive } from 'vue'

/**
 * Pengganti confirm()/alert() pelayar dengan modal sendiri (ModalSahkan.vue, dipasang dalam app.js).
 *
 *   const { sahkan, maklum } = useSahkan()
 *   if (await sahkan({ tajuk: 'Padam jadual?', mesej: '...', butang: 'Padam', bahaya: true })) { ... }
 *   await maklum({ tajuk: 'Tiada jadual dipilih', mesej: '...' })
 */
export const modal = reactive({
    buka: false,
    tajuk: '',
    mesej: '',
    butang: 'Teruskan',
    batal: 'Batal',
    bahaya: false,
    maklumSahaja: false,
    selesai: null,
})

const papar = (opsyen) => new Promise((resolve) => {
    // Modal lama yang belum dijawab dikira sebagai batal
    modal.selesai?.(false)
    Object.assign(modal, {
        butang: 'Teruskan', batal: 'Batal', bahaya: false, maklumSahaja: false, mesej: '',
        ...opsyen,
        buka: true,
        selesai: resolve,
    })
})

export const jawab = (ya) => {
    const selesai = modal.selesai
    modal.buka = false
    modal.selesai = null
    selesai?.(ya)
}

export const useSahkan = () => ({
    sahkan: (opsyen) => papar(opsyen),
    maklum: (opsyen) => papar({ butang: 'Faham', ...opsyen, maklumSahaja: true }),
})
