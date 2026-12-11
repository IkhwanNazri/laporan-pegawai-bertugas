// Format tarikh & status jadual (senarai jadual PKA + modal Lihat jadual). Semua ikut waktu Kuala Lumpur.

const ZON = 'Asia/Kuala_Lumpur'
const fmtTarikh = new Intl.DateTimeFormat('ms-MY', { day: '2-digit', month: '2-digit', year: 'numeric', timeZone: ZON })
const fmtHari = new Intl.DateTimeFormat('ms-MY', { weekday: 'long', timeZone: ZON })
const fmtBulan = new Intl.DateTimeFormat('ms-MY', { month: 'long', year: 'numeric', timeZone: ZON })

export const formatDate = (date) => (date ? fmtTarikh.format(new Date(date)) : '-')
export const formatDay = (date) => (date ? fmtHari.format(new Date(date)) : '-')

export const isMingguan = (j) => String(j.jenis ?? '').toLowerCase() === 'mingguan'
export const tarikhJadual = (j) => (isMingguan(j) ? `${formatDate(j.tarikh_mula)} - ${formatDate(j.tarikh_tamat)}` : formatDate(j.tarikh))
export const hariJadual = (j) => (isMingguan(j) ? `${formatDay(j.tarikh_mula)} - ${formatDay(j.tarikh_tamat)}` : formatDay(j.tarikh))

// 'YYYY-MM' bulan semasa (waktu KL)
export const bulanIni = () => {
    const bahagian = new Intl.DateTimeFormat('en-CA', { year: 'numeric', month: '2-digit', timeZone: ZON }).formatToParts(new Date())
    const ambil = (t) => bahagian.find(b => b.type === t).value
    return `${ambil('year')}-${ambil('month')}`
}
export const labelBulan = (ym) => {
    if (!ym) return 'Semua bulan'
    const [y, m] = ym.split('-').map(Number)
    return fmtBulan.format(new Date(Date.UTC(y, m - 1, 15)))
}
export const tambahBulan = (ym, n) => {
    const [y, m] = ym.split('-').map(Number)
    const d = new Date(Date.UTC(y, m - 1 + n, 1))
    return `${d.getUTCFullYear()}-${String(d.getUTCMonth() + 1).padStart(2, '0')}`
}

// Status e-mel (pil dalam senarai jadual)
const STATUS_EMEL = {
    dihantar: { label: 'Dihantar', kelas: 'bg-emerald-100 text-emerald-700' },
    gagal: { label: 'Gagal', kelas: 'bg-red-100 text-red-700' },
    tiada_emel: { label: 'Tiada e-mel', kelas: 'bg-gray-100 text-gray-500' },
}
const BELUM = { label: 'Belum dihantar', kelas: 'bg-amber-100 text-amber-700' }
export const statusEmel = (j) => STATUS_EMEL[j.emel_status] ?? BELUM
