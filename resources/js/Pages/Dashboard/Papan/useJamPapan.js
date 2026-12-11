// Jam & tarikh semasa (waktu Malaysia), dikemas kini setiap saat
import { computed, onMounted, onUnmounted, ref } from 'vue'

export const useJamPapan = () => {
    const jamAngka = ref(0) // 0-23
    const jam = ref('')
    const ampm = ref('')
    const jamIso = ref('')
    const tarikhHariIni = ref('')

    const kemasJam = () => {
        const kini = new Date()
        // hourCycle h23 supaya jam sentiasa 0-23, kemudian tukar sendiri ke format 12 jam
        const bahagian = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Kuala_Lumpur', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }).formatToParts(kini)
        const ambil = (t) => bahagian.find(b => b.type === t)?.value ?? '00'
        const h = Number(ambil('hour'))
        jamAngka.value = h
        jam.value = `${h % 12 || 12}:${ambil('minute')}` // 14:13 -> 2:13
        ampm.value = h < 12 ? 'AM' : 'PM'
        jamIso.value = kini.toISOString()
        tarikhHariIni.value = kini.toLocaleDateString('ms-MY', { timeZone: 'Asia/Kuala_Lumpur', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
    }
    kemasJam()
    let pemasa
    onMounted(() => { pemasa = setInterval(kemasJam, 1000) })
    onUnmounted(() => clearInterval(pemasa))

    const salam = computed(() => {
        const h = jamAngka.value
        if (h >= 5 && h < 12) return 'Selamat pagi'
        if (h >= 12 && h < 14) return 'Selamat tengah hari'
        if (h >= 14 && h < 19) return 'Selamat petang'
        return 'Selamat malam'
    })

    return { salam, jam, ampm, jamIso, tarikhHariIni }
}
