// Ikon & warna kad tersuai papan pemuka (sepadan dengan App\Models\KadPapan::IKON / WARNA)
import {
    faNoteSticky, faBell, faCalendarDays, faFileLines, faLink, faStar, faTriangleExclamation, faPhone,
} from '@fortawesome/free-solid-svg-icons'

export const IKON_KAD = {
    nota: { ikon: faNoteSticky, label: 'Nota' },
    loceng: { ikon: faBell, label: 'Loceng' },
    kalendar: { ikon: faCalendarDays, label: 'Kalendar' },
    laporan: { ikon: faFileLines, label: 'Laporan' },
    pautan: { ikon: faLink, label: 'Pautan' },
    bintang: { ikon: faStar, label: 'Bintang' },
    amaran: { ikon: faTriangleExclamation, label: 'Amaran' },
    telefon: { ikon: faPhone, label: 'Telefon' },
}

// tema: untuk IkonHias; latar: jalur warna nipis di atas kad
export const WARNA_KAD = {
    ungu: { label: 'Ungu', tema: 'ungu', latar: 'from-[#A78BFA] to-[#5B21B6]' },
    biru: { label: 'Biru', tema: 'biru', latar: 'from-[#7DD3FC] to-[#2563EB]' },
    hijau: { label: 'Hijau', tema: 'hijau', latar: 'from-[#6EE7B7] to-[#059669]' },
    kuning: { label: 'Kuning', tema: 'kuning', latar: 'from-[#FDE68A] to-[#F59E0B]' },
    jambu: { label: 'Jambu', tema: 'jambu', latar: 'from-[#F9A8D4] to-[#DB2777]' },
    merah: { label: 'Merah', tema: 'merah', latar: 'from-[#FDA4AF] to-[#E11D48]' },
    gelap: { label: 'Gelap', tema: 'gelap', latar: 'from-[#6D5BA8] to-[#24124F]' },
}

export const ikonKad = (k) => (IKON_KAD[k] ?? IKON_KAD.nota).ikon
export const warnaKad = (k) => WARNA_KAD[k] ?? WARNA_KAD.ungu
