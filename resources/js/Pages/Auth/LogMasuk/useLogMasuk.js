/**
 * State halaman log masuk: borang, semakan status akaun, popup aktif/lupa, panel salin kata laluan.
 * Login.vue memanggil sediakanLogMasuk(props); komponen anak memanggil useLogMasuk().
 */
import { inject, nextTick, onMounted, provide, reactive, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import axios from 'axios'
import { salinKeKlipbod } from './salinKeKlipbod'

const KUNCI = Symbol('logMasuk')
export const useLogMasuk = () => inject(KUNCI)

const noIcBersih = (v) => (v ?? '').replace(/[^0-9A-Za-z]/g, '')

export const sediakanLogMasuk = (props) => {
    const form = useForm({
        no_ic: props.noIcAwal ?? '',
        password: '',
        remember: false,
    })
    const inputKataLaluan = ref(null)
    const fokusKataLaluan = () => inputKataLaluan.value?.focus()

    // Loading kekal sehingga halaman seterusnya dimuatkan; hilang jika log masuk gagal
    const loggingIn = ref(false)
    const JEDA_LOADING_MS = 1500 // supaya ketiga-tiga bar loading sempat penuh sebelum halaman bertukar
    const submit = () => {
        if (loggingIn.value) return
        loggingIn.value = true
        setTimeout(() => form.post('/login', {
            onError: () => { loggingIn.value = false },
            onCancel: () => { loggingIn.value = false },
            onFinish: () => form.reset('password'),
        }), JEDA_LOADING_MS)
    }

    // ---------------- Popup: aktifkan akaun / lupa kata laluan ----------------
    // mod: aktifkan | lupa | dihantar
    const popup = reactive({ buka: false, mod: 'aktifkan', no_ic: '', memproses: false, ralat: '', hasil: null })
    const inputPopup = ref(null)

    const bukaPopup = (mod) => {
        Object.assign(popup, { buka: true, mod, no_ic: noIcBersih(form.no_ic), memproses: false, ralat: '', hasil: null })
        nextTick(() => inputPopup.value?.focus())
    }
    const tutupPopup = () => {
        const dihantar = popup.mod === 'dihantar'
        popup.buka = false
        if (dihantar) nextTick(fokusKataLaluan)
    }

    // ---------------- Semak status akaun semasa menaip No. KP ----------------
    const semakan = reactive({ memproses: false, status: '', mesej: '', noIc: '' })
    let pemasaSemak = null

    const semakAkaun = async () => {
        const noIc = noIcBersih(form.no_ic)
        if (noIc.length < 3 || noIc === semakan.noIc) return
        semakan.noIc = noIc
        semakan.memproses = true
        semakan.mesej = ''
        try {
            const { data } = await axios.post('/akaun/semak', { no_ic: noIc })
            if (noIc !== noIcBersih(form.no_ic)) return // pengguna sudah menaip No. KP lain
            semakan.status = data.status
            semakan.mesej = data.mesej ?? ''
            if (data.status === 'belum_aktif') bukaPopup('aktifkan')
            if (data.status === 'aktif') nextTick(fokusKataLaluan)
        } catch {
            semakan.status = ''
            semakan.noIc = '' // benarkan cuba semula
        } finally {
            semakan.memproses = false
        }
    }

    // No. KP 12 digit: semak automatik selepas berhenti menaip; ID lain (cth. "admin") disemak semasa keluar medan
    watch(() => form.no_ic, (v) => {
        clearTimeout(pemasaSemak)
        if (noIcBersih(v) !== semakan.noIc) { semakan.status = ''; semakan.mesej = '' }
        if (noIcBersih(v).length >= 12) pemasaSemak = setTimeout(semakAkaun, 400)
    })

    const hantarPermintaan = async () => {
        popup.memproses = true
        popup.ralat = ''
        try {
            const { data } = await axios.post('/akaun/aktif', { no_ic: popup.no_ic })
            popup.hasil = data
            popup.mod = 'dihantar'
            form.no_ic = popup.no_ic
            semakan.noIc = noIcBersih(popup.no_ic)
            semakan.status = data.jenis === 'kata_laluan' ? 'menunggu' : 'aktif'
        } catch (e) {
            popup.ralat = e.response?.data?.message ?? 'Permintaan gagal. Sila cuba lagi.'
        } finally {
            popup.memproses = false
        }
    }

    // ---------------- Panel salin kata laluan (dibuka dari ikon salin dalam e-mel) ----------------
    // Salin -> tanda ✓ -> kad menggelongsor ke borang log masuk (No. KP sudah diisi)
    const paparSalin = ref(!!props.kataLaluanSalin)
    const disalin = ref(false)
    const salinGagal = ref(false)

    const salinKataLaluan = async () => {
        salinGagal.value = false
        try {
            await salinKeKlipbod(props.kataLaluanSalin)
            disalin.value = true
            setTimeout(() => {
                paparSalin.value = false
                setTimeout(fokusKataLaluan, 450) // selepas animasi gelongsor
            }, 900)
        } catch {
            salinGagal.value = true
        }
    }

    onMounted(() => {
        if (!props.noIcAwal) return
        semakan.noIc = noIcBersih(props.noIcAwal)
        semakan.status = 'aktif' // tanda ✓ sahaja
        if (!paparSalin.value) nextTick(fokusKataLaluan)
    })

    const logMasuk = {
        props, form, submit, loggingIn, inputKataLaluan,
        semakan, semakAkaun,
        popup, inputPopup, bukaPopup, tutupPopup, hantarPermintaan,
        paparSalin, disalin, salinGagal, salinKataLaluan,
    }
    provide(KUNCI, logMasuk)
    return logMasuk
}
