// Utiliti tarikh & nama untuk borang jadual PKA.

export const HARI = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu']
export const HARI_PENDEK = ['Ahd', 'Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab']
export const BULAN_PENDEK = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis']
export const NAMA_BULAN_PENUH = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember']

export const toYmd = (d) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

export const dariYmd = (ymd) => new Date(`${ymd}T00:00:00`)

// 2026-12-11 -> 11/12/2026
export const ddmmyyyy = (ymd) => (ymd ? ymd.split('-').reverse().join('/') : '')

// Date -> 11/12/2026 (tanpa sifar di depan)
export const fmtJnY = (d) => `${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()}`

export const hariDari = (ymd) => (ymd ? HARI[dariYmd(ymd).getDay()] : '')

// Isnin bagi minggu yang mengandungi tarikh d
export const isninBagi = (d) => {
    const isnin = new Date(d)
    isnin.setDate(d.getDate() - ((d.getDay() + 6) % 7))
    return isnin
}

// 'Minggu 1' hingga 'Minggu 5' ikut hari bulan
export const labelMinggu = (d) => `Minggu ${Math.min(Math.ceil(d.getDate() / 7), 5)}`

// Blok tarikh pentas pratonton: { hari: 'Jum', hb: 11, bulan: 'Dis 2026' }
export const blokTarikh = (ymd) => {
    if (!ymd) return null
    const d = dariYmd(ymd)
    return { hari: HARI_PENDEK[d.getDay()], hb: d.getDate(), bulan: `${BULAN_PENDEK[d.getMonth()]} ${d.getFullYear()}` }
}

// Nama ringkas untuk pil (buang bin/binti dan seterusnya)
export const namaPendek = (nama) => (nama ?? '').split(/\s+(?:bin|binti|bt|bte|b\.|a\/l|a\/p)\s+/i)[0]
