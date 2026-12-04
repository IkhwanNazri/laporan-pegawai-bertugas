// Label & warna bagi setiap kategori e-mel peti masuk (lihat EmailController / UserInboxNotification)
export const KATEGORI = {
    jadual: { label: 'Jadual', kelas: 'bg-violet-100 text-violet-700', titik: 'bg-violet-500' },
    peringatan: { label: 'Peringatan', kelas: 'bg-red-100 text-red-700', titik: 'bg-red-500' },
    disahkan: { label: 'Disahkan', kelas: 'bg-emerald-100 text-emerald-700', titik: 'bg-emerald-500' },
    selesai: { label: 'Selesai', kelas: 'bg-emerald-100 text-emerald-700', titik: 'bg-emerald-500' },
    ditolak: { label: 'Ditolak', kelas: 'bg-red-100 text-red-700', titik: 'bg-red-500' },
    tindakan: { label: 'Tindakan', kelas: 'bg-amber-100 text-amber-700', titik: 'bg-amber-500' },
    kemaskini: { label: 'Kemas kini', kelas: 'bg-amber-100 text-amber-700', titik: 'bg-amber-500' },
    baharu: { label: 'Baharu', kelas: 'bg-blue-100 text-blue-700', titik: 'bg-blue-500' },
}

export const kategoriEmel = (kunci) => KATEGORI[kunci] ?? KATEGORI.baharu

export const urlKandungan = (urlPapar, id) => `${urlPapar.asas}/${id}${urlPapar.akhiran ?? ''}?t=${Date.now()}`
