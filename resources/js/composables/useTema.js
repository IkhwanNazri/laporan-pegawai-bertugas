import { ref } from 'vue'

// Dikongsi semua komponen (di luar function). Nilai awal ikut class yang
// diletak oleh skrip kecil dalam app.blade.php (elak kelip putih).
const gelap = ref(typeof document !== 'undefined' && document.documentElement.classList.contains('dark'))

export function useTema() {
    const tukar = () => {
        gelap.value = !gelap.value
        document.documentElement.classList.toggle('dark', gelap.value)
        try { localStorage.setItem('tema', gelap.value ? 'gelap' : 'cerah') } catch { /* abaikan */ }
    }

    return { gelap, tukar }
}
