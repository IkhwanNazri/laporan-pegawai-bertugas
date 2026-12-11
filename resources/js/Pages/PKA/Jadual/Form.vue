<script setup>
/**
 * Borang jadual bertugas PKA (harian / mingguan).
 * 1. Pilih bahagian -> senarai pegawai bahagian itu (DB personel, bawah gred 48)
 * 2. Cari / susun / pilih pegawai -> bahagian & e-mel auto (dipapar dalam pratonton)
 * 3. Isi aras, tarikh & pegawai ganti (dari bahagian yang sama)
 * Kanan: pratonton slip rasmi KPN yang dikemas kini serta-merta.
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '../../../Layouts/AppLayout.vue'
import InputTarikh from '../../Components/InputTarikh.vue'

const props = defineProps({
    jenis: { type: String, default: 'harian' }, // 'harian' | 'mingguan'
    bahagians: { type: Array, default: () => [] }, // [{ id, nama, singkatan, bilangan }]
    pegawais: { type: Array, default: () => [] }, // [{ nokp, name, jawatan, gred, gred_no, bahagian_id, email }]
    senaraiAras: { type: Array, default: () => ['5', '6', '7', '8', '9', '10'] },
    gredDikecualikan: { type: Number, default: 48 }, // gred ini ke atas dikecualikan
    jadual: { type: Object, default: null }, // ada = mod edit
    jadualSedia: { type: Array, default: () => [] }, // jadual sedia ada untuk pratonton penuh
})

const isMingguan = props.jenis === 'mingguan'
const isEdit = !!props.jadual

const tabs = [
    { kunci: 'harian', label: 'Harian', href: '/pka/jadual/harian' },
    { kunci: 'mingguan', label: 'Mingguan', href: '/pka/jadual/mingguan' },
]

// ---------------- Tarikh ----------------
const toYmd = (d) =>
    `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

const today = new Date()
const monday = new Date(today)
monday.setDate(today.getDate() + (today.getDay() === 0 ? -6 : 1 - today.getDay()))

const form = useForm({
    jenis: props.jenis,
    pegawai_nokp: props.jadual?.pegawai_nokp ?? '',
    pegawai_ganti_nokp: props.jadual?.pegawai_ganti_nokp ?? '',
    // PKA hanya ada satu aras: terus dipilih
    aras: props.jadual?.aras ?? (props.senaraiAras.length === 1 ? props.senaraiAras[0] : ''),
    tarikh: props.jadual?.tarikh ?? '',
    tarikh_mula: props.jadual?.tarikh_mula ?? '',
    tarikh_tamat: props.jadual?.tarikh_tamat ?? '',
    bulan: '',
    minggu: '',
    hantar_emel: true, // mod edit: hantar e-mel makluman kemas kini
})

// Auto isi tarikh tamat (+4 hari), bulan & minggu bila tarikh mula berubah
const onTarikhMula = () => {
    if (!form.tarikh_mula) return
    const mula = new Date(form.tarikh_mula)
    const tamat = new Date(mula)
    tamat.setDate(mula.getDate() + 4)

    form.tarikh_tamat = toYmd(tamat)
    form.bulan = form.tarikh_mula.slice(0, 7)
    form.minggu = `Minggu ${Math.min(Math.ceil(mula.getDate() / 7), 5)}`
}

if (isMingguan) {
    if (!form.tarikh_mula) form.tarikh_mula = toYmd(monday)
    const tamatAsal = form.tarikh_tamat
    onTarikhMula()
    if (isEdit && tamatAsal) form.tarikh_tamat = tamatAsal
}
watch(() => form.tarikh_mula, onTarikhMula) // auto isi tarikh tamat bila tarikh mula ditukar

// ---------------- Tapis, cari & susun pegawai ----------------
const bahagianId = ref(props.jadual?.bahagian_personel_id ?? '')
const carian = ref('')
const susunan = ref('nama_asc')
const hanyaAdaEmel = ref(false)
const bukaTapis = ref(false)
// Titik pada butang susun bila ada tetapan selain lalai
const tapisAktif = computed(() => susunan.value !== 'nama_asc' || hanyaAdaEmel.value)

const pilihanSusunan = [
    { kunci: 'nama_asc', label: 'Nama (A - Z)' },
    { kunci: 'nama_desc', label: 'Nama (Z - A)' },
    { kunci: 'gred_desc', label: 'Gred (tinggi - rendah)' },
    { kunci: 'gred_asc', label: 'Gred (rendah - tinggi)' },
]

const bandingkan = {
    nama_asc: (a, b) => a.name.localeCompare(b.name),
    nama_desc: (a, b) => b.name.localeCompare(a.name),
    gred_desc: (a, b) => (b.gred_no - a.gred_no) || a.name.localeCompare(b.name),
    gred_asc: (a, b) => (a.gred_no - b.gred_no) || a.name.localeCompare(b.name),
}

const bahagianDipilih = computed(() => props.bahagians.find(b => b.id === bahagianId.value) ?? null)

const pegawaiBahagian = computed(() =>
    bahagianId.value ? props.pegawais.filter(p => p.bahagian_id === bahagianId.value) : []
)

const senaraiPegawai = computed(() => {
    const kata = carian.value.trim().toLowerCase()
    return pegawaiBahagian.value
        .filter(p => !hanyaAdaEmel.value || p.email)
        .filter(p => !kata || [p.name, p.nokp, p.jawatan, p.gred].some(v => (v ?? '').toLowerCase().includes(kata)))
        .sort(bandingkan[susunan.value])
})

const pegawaiDipilih = computed(() => props.pegawais.find(p => p.nokp === form.pegawai_nokp) ?? null)

// Pegawai ganti: bahagian yang sama, tidak termasuk pegawai bertugas
const senaraiGanti = computed(() =>
    pegawaiBahagian.value.filter(p => p.nokp !== form.pegawai_nokp).sort(bandingkan[susunan.value])
)

// Tukar bahagian -> kosongkan pilihan lama
watch(bahagianId, () => {
    form.pegawai_nokp = ''
    form.pegawai_ganti_nokp = ''
    carian.value = ''
})
watch(() => form.pegawai_nokp, (nokp) => {
    if (form.pegawai_ganti_nokp === nokp) form.pegawai_ganti_nokp = ''
})

// Mod edit: pegawai asal mungkin tidak lagi layak (tidak aktif / gred melebihi had)
const pegawaiAsalTiada = isEdit && !!props.jadual?.pegawai_nokp && !props.pegawais.some(p => p.nokp === props.jadual.pegawai_nokp)

// Mod edit: tatal senarai ke pegawai yang sedang dipilih
onMounted(async () => {
    if (!isEdit || !bukaSenarai.value) return
    await nextTick()
    document.querySelector('[role="radiogroup"] input:checked')?.closest('label')?.scrollIntoView({ block: 'center' })
})

const submit = () => isEdit ? form.put(`/pka/jadual/${props.jadual.id}`) : form.post('/pka/jadual')

// ---------------- Pratonton slip (kemas kini serta-merta) ----------------
const HARI = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu']
const ddmmyyyy = (ymd) => (ymd ? ymd.split('-').reverse().join('/') : '')
const hariDari = (ymd) => (ymd ? HARI[new Date(`${ymd}T00:00:00`).getDay()] : '')
const pegawaiGanti = computed(() => props.pegawais.find(p => p.nokp === form.pegawai_ganti_nokp) ?? null)
const tarikhPratonton = computed(() => {
    if (isMingguan) return form.tarikh_mula ? `${ddmmyyyy(form.tarikh_mula)} – ${ddmmyyyy(form.tarikh_tamat)}` : ''
    return form.tarikh ? `${ddmmyyyy(form.tarikh)} (${hariDari(form.tarikh)})` : ''
})
const pengguna = computed(() => usePage().props.auth?.user)
const arasTunggal = computed(() => props.senaraiAras.length === 1)

// ---------------- Paparan interaktif ----------------
const pilih = 'kawalan-pilih'
const tema = isMingguan ? 'tema-oren' : 'tema-ungu'

// Inisial avatar (abaikan bin/binti/a/l/a/p)
const inisial = (nama) => (nama ?? '')
    .replace(/\b(bin|binti|bt|bte|b\.|a\/l|a\/p)\b/gi, ' ')
    .trim().split(/\s+/).slice(0, 2).map(w => w[0] ?? '').join('').toUpperCase()
const WARNA_AVATAR = isMingguan
    ? ['#EA580C', '#F59E0B', '#F43F5E', '#FB923C', '#C2410C']
    : ['#7A3FD1', '#A78BFA', '#4B2E91', '#8B5CF6', '#6D28D9']
const warnaAvatar = (nokp) => WARNA_AVATAR[[...String(nokp ?? '')].reduce((a, c) => a + c.charCodeAt(0), 0) % WARNA_AVATAR.length]

// Kemajuan pengisian
const langkahA = computed(() => !!form.pegawai_nokp)
const langkahB = computed(() => !!form.aras && (isMingguan ? !!(form.minggu && form.tarikh_mula && form.tarikh_tamat) : !!form.tarikh))
const semakan = computed(() => [
    { label: 'Bahagian', ok: !!bahagianId.value },
    { label: 'Pegawai', ok: langkahA.value },
    { label: 'Aras', ok: !!form.aras },
    { label: 'Tarikh', ok: isMingguan ? !!form.tarikh_mula : !!form.tarikh },
])
const bilLengkap = computed(() => semakan.value.filter(s => s.ok).length)
const lengkap = computed(() => langkahA.value && langkahB.value)

// Blok tarikh pada pentas pratonton
const HARI_PENDEK = ['Ahd', 'Isn', 'Sel', 'Rab', 'Kha', 'Jum', 'Sab']
const BULAN_PENDEK = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis']
const tarikhPentas = computed(() => {
    const ymd = isMingguan ? form.tarikh_mula : form.tarikh
    if (!ymd) return null
    const d = new Date(`${ymd}T00:00:00`)
    return { hari: HARI_PENDEK[d.getDay()], hb: d.getDate(), bulan: `${BULAN_PENDEK[d.getMonth()]} ${d.getFullYear()}` }
})

// Tajuk dipecah ikut perkataan untuk pendedahan bertopeng
const kataTajuk = `${isEdit ? 'Kemas kini jadual' : 'Jadual bertugas'} ${isMingguan ? 'mingguan' : 'harian'}`.split(' ')


// ---------------- Senarai melipat selepas memilih ----------------
const bukaSenarai = ref(true) // senarai sentiasa terbuka supaya boleh tukar bila-bila masa
const inputCari = ref(null)
const kadB = ref(null)
const kurangGerak = typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
let pemasaLipat = null

// Biar tanda semak sempat muncul, kemudian lipat & bawa ke langkah B
const pilihSelesai = () => {
    clearTimeout(pemasaLipat)
    pemasaLipat = setTimeout(() => {
        bukaSenarai.value = false
        carian.value = ''
        setTimeout(() => keLangkah('B'), kurangGerak ? 0 : 180)
    }, kurangGerak ? 0 : 280)
}

const tukarPegawai = async () => {
    clearTimeout(pemasaLipat)
    bukaSenarai.value = true
    await nextTick()
    bahagianBuka.value = bahagianId.value
    inputCari.value?.focus({ preventScroll: true })
}

watch(bahagianId, () => { bukaSenarai.value = true })

// ---------------- Jalur tarikh (14 hari akan datang) ----------------
const hariPilihan = Array.from({ length: 14 }, (_, i) => {
    const d = new Date(today)
    d.setDate(today.getDate() + i)
    return {
        ymd: toYmd(d),
        hari: i === 0 ? 'Hari ini' : HARI_PENDEK[d.getDay()],
        hb: d.getDate(),
        bulan: BULAN_PENDEK[d.getMonth()],
        rehat: d.getDay() === 0 || d.getDay() === 6,
    }
})
const tarikhLuarJalur = computed(() => !!form.tarikh && !hariPilihan.some(h => h.ymd === form.tarikh))

// ---------------- Wizard: langkah meluncur ke tepi ----------------
const langkah = ref('A')
const arah = ref('depan')
const keLangkah = (k) => {
    if (k === langkah.value) return
    arah.value = k === 'B' ? 'depan' : 'belakang'
    langkah.value = k
}
const senaraiLangkah = computed(() => [
    { kunci: 'A', tajuk: 'Pegawai bertugas', ringkas: pegawaiDipilih.value?.name ?? 'Belum dipilih', siap: langkahA.value },
    { kunci: 'B', tajuk: 'Butiran tugas', ringkas: tarikhPratonton.value || (isMingguan ? 'Aras dan minggu' : 'Aras dan tarikh'), siap: langkahB.value },
])
// Ralat dari pelayan: bawa ke langkah yang berkaitan
watch(() => form.errors, (e) => {
    if (!Object.keys(e).length) return
    keLangkah(e.pegawai_nokp ? 'A' : 'B')
})


// ---------------- Bahagian sebagai senarai (akordion) ----------------
const bahagianBuka = ref(props.jadual?.bahagian_personel_id ?? '')
const bahagianTutup = ref('') // kekalkan kandungan semasa animasi tutup
let pemasaTutup = null
const togolBahagian = (id, e) => {
    const panel = e?.currentTarget?.nextElementSibling
    if (bahagianBuka.value) {
        bahagianTutup.value = bahagianBuka.value
        clearTimeout(pemasaTutup)
        pemasaTutup = setTimeout(() => { bahagianTutup.value = '' }, 420)
    }
    bahagianBuka.value = bahagianBuka.value === id ? '' : id
    if (bahagianBuka.value && panel) {
        setTimeout(() => panel.scrollIntoView({ block: 'nearest', behavior: kurangGerak ? 'auto' : 'smooth' }), 400)
    }
}

const pegawaiIkutBahagian = computed(() => {
    const peta = {}
    for (const p of props.pegawais) (peta[p.bahagian_id] ??= []).push(p)
    for (const k in peta) peta[k].sort((a, b) => a.name.localeCompare(b.name))
    return peta
})
const pegawaiUntuk = (id) => pegawaiIkutBahagian.value[id] ?? []
const namaBahagian = (id) => {
    const b = props.bahagians.find(x => x.id === id)
    return b?.singkatan || b?.nama || ''
}

const carianAktif = computed(() => carian.value.trim().length >= 2)
const hasilCarian = computed(() => {
    if (!carianAktif.value) return []
    const kata = carian.value.trim().toLowerCase()
    return props.pegawais
        .filter(p => [p.name, p.nokp, p.jawatan, p.gred].some(v => (v ?? '').toLowerCase().includes(kata)))
        .sort((a, b) => a.name.localeCompare(b.name))
        .slice(0, 40)
})

// Pilih pegawai: bahagian ikut pegawai secara automatik
const pilihPegawai = async (p) => {
    // Tekan pegawai yang sama sekali lagi = nyahpilih
    if (form.pegawai_nokp === p.nokp) {
        form.pegawai_nokp = ''
        return
    }
    if (bahagianId.value !== p.bahagian_id) {
        bahagianId.value = p.bahagian_id
        await nextTick() // biar pemerhati bahagian (kosongkan pilihan lama) selesai dahulu
    }
    bahagianBuka.value = p.bahagian_id
    form.pegawai_nokp = p.nokp
}

const namaPenuhBahagian = (id) => props.bahagians.find(x => x.id === id)?.nama ?? ''

// Nama ringkas untuk pil (buang bin/binti dan seterusnya); nama penuh dalam tooltip
const namaPendek = (nama) => (nama ?? '').split(/\s+(?:bin|binti|bt|bte|b\.|a\/l|a\/p)\s+/i)[0]

// ---------------- Intai: pratonton ikut tetikus sebelum memilih ----------------
const intaiPegawai = ref(null)
const intaiTarikh = ref('')
const pegawaiPapar = computed(() => intaiPegawai.value ?? pegawaiDipilih.value)
const tarikhPentasPapar = computed(() => {
    const ymd = isMingguan ? form.tarikh_mula : (intaiTarikh.value || form.tarikh)
    if (!ymd) return null
    const d = new Date(`${ymd}T00:00:00`)
    return { hari: HARI_PENDEK[d.getDay()], hb: d.getDate(), bulan: `${BULAN_PENDEK[d.getMonth()]} ${d.getFullYear()}` }
})
const sedangIntai = computed(() =>
    (!!intaiPegawai.value && intaiPegawai.value.nokp !== form.pegawai_nokp) ||
    (!!intaiTarikh.value && intaiTarikh.value !== form.tarikh))
// Lepas memilih / tukar langkah, kosongkan intai
watch([() => form.pegawai_nokp, () => form.tarikh, langkah], () => { intaiPegawai.value = null; intaiTarikh.value = '' })

// Garis penyambung: separuh bila bahagian dibuka, penuh bila pegawai dipilih
const kemajuanA = computed(() => langkahA.value ? 1 : (bahagianBuka.value || bahagianId.value ? 0.4 : 0))

// ---------------- Minggu pantas (8 minggu bermula minggu ini) ----------------
const mingguPilihan = Array.from({ length: 8 }, (_, i) => {
    const m = new Date(monday)
    m.setDate(monday.getDate() + i * 7)
    const j = new Date(m)
    j.setDate(m.getDate() + 4)
    return {
        ymd: toYmd(m),
        label: i === 0 ? 'Minggu ini' : `Minggu ${Math.min(Math.ceil(m.getDate() / 7), 5)}`,
        julat: `${m.getDate()}–${j.getDate()}`,
        bulan: BULAN_PENDEK[m.getMonth()],
    }
})
const mingguLuarJalur = computed(() => !!form.tarikh_mula && !mingguPilihan.some(m => m.ymd === form.tarikh_mula))
const julatDipilih = computed(() => {
    if (!form.tarikh_mula) return ''
    const m = new Date(`${form.tarikh_mula}T00:00:00`)
    const j = form.tarikh_tamat ? new Date(`${form.tarikh_tamat}T00:00:00`) : m
    return `${m.getDate()}–${j.getDate()}`
})

// ---------------- Pratonton jadual penuh (kalendar bulan) ----------------
const hariIni = toYmd(today)
const bulanPapar = ref(((isMingguan ? form.tarikh_mula : form.tarikh) || hariIni).slice(0, 7))
// Ikut bulan tarikh yang dipilih dalam borang
watch(() => (isMingguan ? form.tarikh_mula : form.tarikh), (ymd) => { if (ymd) bulanPapar.value = ymd.slice(0, 7) })
const tukarBulan = (n) => {
    const [y, m] = bulanPapar.value.split('-').map(Number)
    const d = new Date(y, m - 1 + n, 1)
    bulanPapar.value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}
const NAMA_BULAN_PENUH = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember']
const labelBulanPapar = computed(() => {
    const [y, m] = bulanPapar.value.split('-').map(Number)
    return `${NAMA_BULAN_PENUH[m - 1]} ${y}`
})

// Minggu (Isnin - Jumaat) yang menyentuh bulan dipapar
const mingguBulan = computed(() => {
    const [y, m] = bulanPapar.value.split('-').map(Number)
    const awal = new Date(y, m - 1, 1)
    const isnin = new Date(awal)
    isnin.setDate(awal.getDate() - ((awal.getDay() + 6) % 7))
    const out = []
    for (let k = 0; k < 6; k++) {
        const hari = Array.from({ length: 5 }, (_, i) => {
            const d = new Date(isnin)
            d.setDate(isnin.getDate() + i)
            return { ymd: toYmd(d), hb: d.getDate(), dalamBulan: d.getMonth() === m - 1, i }
        })
        if (hari.some(h => h.dalamBulan)) out.push({ isnin: toYmd(isnin), hari })
        isnin.setDate(isnin.getDate() + 7)
    }
    return out
})

// Draf (borang semasa) dipaparkan bersama jadual sedia ada
const draf = computed(() => {
    const p = pegawaiPapar.value
    if (!p) return null
    return {
        id: 'draf',
        draf: true,
        pegawai: p.name,
        bahagian: namaBahagian(p.bahagian_id),
        ganti: pegawaiGanti.value?.name ?? null,
        aras: String(form.aras ?? ''),
    }
})
const sepadanAras = (j) => !form.aras || j.aras === String(form.aras)

const entriHari = (ymd) => {
    const senarai = props.jadualSedia.filter(j => j.jenis === 'harian' && j.tarikh === ymd && sepadanAras(j))
    const tarikhDraf = intaiTarikh.value || form.tarikh
    return (!isMingguan && draf.value && ymd === tarikhDraf) ? [draf.value, ...senarai] : senarai
}
const entriMinggu = (isnin) => {
    const senarai = props.jadualSedia.filter(j => j.jenis === 'mingguan' && j.tarikh_mula === isnin && sepadanAras(j))
    return (isMingguan && draf.value && isnin === form.tarikh_mula) ? [draf.value, ...senarai] : senarai
}

const bilEntriBulan = computed(() => props.jadualSedia.filter(j =>
    j.jenis === (isMingguan ? 'mingguan' : 'harian') && sepadanAras(j) &&
    (isMingguan ? (j.tarikh_mula ?? '').slice(0, 7) === bulanPapar.value : (j.tarikh ?? '').slice(0, 7) === bulanPapar.value)
).length + (draf.value && ((isMingguan ? form.tarikh_mula : form.tarikh) ?? '').slice(0, 7) === bulanPapar.value ? 1 : 0))

// Butiran: hari/minggu yang ditunjuk tetikus, jika tiada -> tarikh borang
const fokusHari = ref('')
const fokusMinggu = ref('')
const kunciButiran = computed(() => isMingguan ? (fokusMinggu.value || form.tarikh_mula || '-') : (fokusHari.value || form.tarikh || '-'))
const entriButiran = computed(() => {
    const k = kunciButiran.value
    if (k === '-') return []
    return isMingguan ? entriMinggu(k) : entriHari(k)
})
const tajukButiran = computed(() => {
    const k = kunciButiran.value
    if (k === '-') return isMingguan ? 'Pilih minggu' : 'Pilih tarikh'
    const d = new Date(`${k}T00:00:00`)
    if (isMingguan) {
        const j = new Date(d); j.setDate(d.getDate() + 4)
        return `Minggu ${d.getDate()} – ${j.getDate()} ${NAMA_BULAN_PENUH[j.getMonth()]}`
    }
    return `${HARI[d.getDay()]}, ${d.getDate()} ${NAMA_BULAN_PENUH[d.getMonth()]} ${d.getFullYear()}`
})

// Tekan tarikh dalam kalendar = pilih tarikh tugas (harian) / minggu (mingguan)
const pilihHariKalendar = (ymd) => {
    if (isMingguan) {
        const d = new Date(`${ymd}T00:00:00`)
        d.setDate(d.getDate() - ((d.getDay() + 6) % 7))
        form.tarikh_mula = toYmd(d)
    } else {
        form.tarikh = ymd
    }
}

// ---------------- Pratonton Lampiran rasmi (A harian / B mingguan) ----------------
const HARI_LAMPIRAN = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu']
const fmtJnY = (d) => `${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()}`
const bahagianLampiran = computed(() => pegawaiPapar.value?.bahagian_id ?? bahagianId.value ?? '')
const namaBahagianLampiran = computed(() => props.bahagians.find(b => b.id === bahagianLampiran.value)?.nama ?? '')
const urlLihatPenuh = computed(() => '/pka/jadual/cetak?' + new URLSearchParams(Object.entries({
    bulan: bulanPapar.value, bahagian: bahagianLampiran.value, aras: form.aras, jenis: isMingguan ? 'mingguan' : 'harian',
}).filter(([, v]) => v)).toString())

const jadualLampiran = computed(() => props.jadualSedia.filter(j => j.bahagian_id === bahagianLampiran.value && sepadanAras(j)))
const kePegawai = (j) => ({ id: j.id, nama: j.pegawai ?? '-', jawatan: j.jawatan, gred: j.gred, telefon: j.telefon, ganti: j.ganti })
const pegawaiDraf = computed(() => {
    const p = pegawaiPapar.value
    if (!p) return null
    return { id: 'draf', draf: true, nama: p.name, jawatan: p.jawatan, gred: p.gred, telefon: '', ganti: pegawaiGanti.value?.name ?? null }
})

const barisLampiran = computed(() => {
    const [y, m] = bulanPapar.value.split('-').map(Number)
    const awal = new Date(y, m - 1, 1)
    const akhir = new Date(y, m, 0)
    const draf = pegawaiDraf.value
    const baris = []

    if (!isMingguan) {
        // Lampiran A: setiap hari bekerja; jadual harian hari itu + jadual mingguan yang meliputinya
        const tarikhDraf = intaiTarikh.value || form.tarikh
        for (let d = new Date(awal); d <= akhir; d.setDate(d.getDate() + 1)) {
            if (d.getDay() === 0 || d.getDay() === 6) continue
            const ymd = toYmd(d)
            const senarai = jadualLampiran.value
                .filter(j => j.jenis === 'mingguan' ? (j.tarikh_mula <= ymd && ymd <= j.tarikh_tamat) : j.tarikh === ymd)
                .map(kePegawai)
            if (draf && ymd === tarikhDraf) senarai.unshift(draf)
            baris.push({ kunci: ymd, ymd, boleh: true, tarikh: `${fmtJnY(d)} (${HARI_LAMPIRAN[d.getDay()]})`, pegawai: senarai })
        }
        return baris
    }

    // Lampiran B: minggu Isnin-Jumaat yang hari Jumaatnya dalam bulan itu
    const isnin = new Date(awal)
    isnin.setDate(awal.getDate() - ((awal.getDay() + 6) % 7))
    const jumaatPertama = new Date(isnin); jumaatPertama.setDate(isnin.getDate() + 4)
    if (jumaatPertama < awal) isnin.setDate(isnin.getDate() + 7)
    let bil = 1
    while (true) {
        const jumaat = new Date(isnin); jumaat.setDate(isnin.getDate() + 4)
        if (jumaat > akhir) break
        const mula = toYmd(isnin), tamat = toYmd(jumaat)
        const senarai = jadualLampiran.value
            .filter(j => j.jenis === 'mingguan' && (j.tarikh_mula ?? j.tarikh) <= tamat && (j.tarikh_tamat ?? j.tarikh) >= mula)
            .map(kePegawai)
        if (draf && form.tarikh_mula && form.tarikh_mula <= tamat && (form.tarikh_tamat || form.tarikh_mula) >= mula) senarai.unshift(draf)
        baris.push({ kunci: mula, ymd: mula, boleh: true, minggu: `MINGGU ${bil++}`, tarikh: `${fmtJnY(isnin)} – ${fmtJnY(jumaat)}`, pegawai: senarai })
        isnin.setDate(isnin.getDate() + 7)
    }
    return baris
})

// Tekan baris lampiran = pilih tarikh/minggu itu
const pilihBarisLampiran = (r) => {
    if (isMingguan) form.tarikh_mula = r.ymd
    else form.tarikh = r.ymd
}

// ---------------- Lampiran muat skrin (tiada skrol ke bawah) ----------------
const pentasLampiran = ref(null)
const kertasEl = ref(null)
const skalaKertas = ref(1)
const tinggiKertas = ref(null)
const besarkanLampiran = ref(false)

const cariPenatal = (el) => {
    for (let n = el?.parentElement; n; n = n.parentElement) {
        const oy = getComputedStyle(n).overflowY
        if (oy === 'auto' || oy === 'scroll') return n
    }
    return document.scrollingElement || document.documentElement
}

const muatKertas = () => {
    const kotak = pentasLampiran.value
    const k = kertasEl.value
    if (!kotak || !k) return
    const LEBAR_A4 = 794
    const skalaLebar = Math.min(1, (kotak.clientWidth - 24) / LEBAR_A4)
    if (besarkanLampiran.value || window.innerWidth < 1280) {
        skalaKertas.value = skalaLebar
        tinggiKertas.value = Math.ceil(k.offsetHeight * skalaLebar)
        return
    }
    const penatal = cariPenatal(kotak)
    const akar = penatal === document.documentElement || penatal === document.scrollingElement
    const atasPenatal = akar ? 0 : penatal.getBoundingClientRect().top
    const atas = kotak.getBoundingClientRect().top - atasPenatal + (penatal.scrollTop || 0)
    const tinggiTersedia = (akar ? window.innerHeight : penatal.clientHeight) - atas - 56
    const asal = k.offsetHeight
    const s = Math.max(0.3, Math.min(skalaLebar, tinggiTersedia / asal))
    skalaKertas.value = s
    tinggiKertas.value = Math.ceil(asal * s)
}
const muatKemudian = () => nextTick(() => { muatKertas(); setTimeout(muatKertas, 380) })

let pemerhati = null
onMounted(() => {
    muatKemudian()
    window.addEventListener('resize', muatKertas)
    if (window.ResizeObserver && pentasLampiran.value) {
        pemerhati = new ResizeObserver(() => muatKertas())
        pemerhati.observe(pentasLampiran.value)
    }
    document.fonts?.ready?.then(muatKertas)
})
onBeforeUnmount(() => {
    window.removeEventListener('resize', muatKertas)
    pemerhati?.disconnect()
})
watch([barisLampiran, bulanPapar, bahagianLampiran, besarkanLampiran, langkah], muatKemudian)
</script>

<template>
    <AppLayout>
        <div :class="['mx-auto w-full max-w-[1180px] pb-12 xl:max-w-[1680px]', tema]">
            <!-- Kepala halaman -->
            <p class="masuk text-xs text-[#6B6675] dark:text-[#8F8AA8]">
                <Link href="/pka/jadual" class="hover:text-[var(--aksen)]">Jadual</Link>
                <span class="mx-1 text-[#B9B4C4]">/</span>{{ isEdit ? 'Kemas kini jadual' : `Jadual ${isMingguan ? 'mingguan' : 'harian'}` }}
            </p>
            <div class="mt-1 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="tajuk-halaman" :aria-label="kataTajuk.join(' ')">
                        <span v-for="(k, i) in kataTajuk" :key="i" class="topeng" aria-hidden="true">
                            <span class="kata" :style="{ '--i': i }">{{ k }}</span>
                        </span>
                    </h1>
                    <p class="masuk mt-1.5 text-[15px] text-[#6B6675] dark:text-[#8F8AA8]" style="--tunda: 240ms">
                        {{ isMingguan ? 'Tetapkan pegawai bertugas bagi satu minggu (Isnin hingga Jumaat).' : 'Tetapkan pegawai bertugas bagi satu tarikh.' }}
                        E-mel makluman dihantar selepas disimpan.
                    </p>
                </div>
                <div v-if="!isEdit" class="segmen masuk" style="--tunda: 200ms" role="tablist">
                    <Link v-for="t in tabs" :key="t.kunci" :href="t.href" role="tab" :aria-selected="t.kunci === jenis"
                        :class="['segmen-item tekan', `tab-${t.kunci}`, { aktif: t.kunci === jenis }]">
                        <span class="tab-titik" aria-hidden="true"></span>{{ t.label }}
                    </Link>
                </div>
            </div>

            <div
                class="mt-5 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px] xl:grid-cols-[minmax(0,1.2fr)_290px_minmax(0,0.9fr)]">
                <!-- ================= BORANG ================= -->
                <form @submit.prevent="langkah === 'A' ? (langkahA && keLangkah('B')) : submit()"
                    class="min-w-0 space-y-6">
                    <!-- Ralat / amaran -->
                    <div v-if="Object.keys(form.errors).length" role="alert" class="notis">
                        <span class="titik bg-[#B42318]"></span>
                        <div>
                            <p class="font-semibold text-[#B42318] dark:text-[#FCA5A5]">Sila semak maklumat berikut</p>
                            <ul class="mt-1 space-y-0.5">
                                <li v-for="(msg, key) in form.errors" :key="key">{{ msg }}</li>
                            </ul>
                        </div>
                    </div>
                    <div v-if="pegawaiAsalTiada" role="alert" class="notis">
                        <span class="titik bg-[#C77700]"></span>
                        <p>Pegawai asal jadual ini tiada dalam senarai pegawai layak (tidak aktif, tiada rekod personel
                            atau gred {{ gredDikecualikan }} ke atas). Sila pilih pegawai lain sebelum menyimpan.</p>
                    </div>

                    <!-- ---------- A. PEGAWAI BERTUGAS ---------- -->
                    <section class="kad kad-langkah masuk" style="--tunda: 120ms">
                        <!-- Penunjuk langkah: segmen dengan pentas ilustrasi (selari kad pilihan) -->
                        <nav class="segmen-langkah" aria-label="Langkah borang">
                            <span class="sl-thumb" :style="{ transform: `translateX(${langkah === 'A' ? 0 : 100}%)` }"
                                aria-hidden="true"></span>
                            <button v-for="(l, i) in senaraiLangkah" :key="l.kunci" type="button"
                                @click="keLangkah(l.kunci)"
                                :class="['sl-item', { aktif: langkah === l.kunci, siap: l.siap }]"
                                :aria-current="langkah === l.kunci ? 'step' : undefined">
                                <span class="sl-pentas" aria-hidden="true">
                                    <span class="sl-helai-belakang"></span>
                                    <!-- Langkah 1: pil nama mini -->
                                    <span v-if="l.kunci === 'A'" class="sl-depan">
                                        <span v-for="(w, n) in [26, 18, 22]" :key="n" class="sl-pil"
                                            :class="{ isi: n === 0 && langkahA }" :style="{ '--n': n }">
                                            <span class="sl-pil-titik"></span>
                                            <span class="sl-pil-bar" :style="{ width: `${w}px` }"></span>
                                        </span>
                                    </span>
                                    <!-- Langkah 2: blok tarikh mini (ikut tarikh dipilih) -->
                                    <span v-else class="sl-depan sl-tarikh">
                                        <Transition name="pudar" mode="out-in">
                                            <span :key="tarikhPentas?.hb ?? 'kosong'" class="block">
                                                <span class="sl-hari">{{ tarikhPentas?.hari ?? 'Hari' }}</span>
                                                <span class="sl-hb">{{ tarikhPentas?.hb ?? '—' }}</span>
                                            </span>
                                        </Transition>
                                    </span>
                                    <span class="sl-semak">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                    </span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="sl-label"><span class="sl-titik"></span>Langkah {{ i + 1 }}<span
                                            class="sr-only">{{ l.siap ? ', lengkap' : '' }}</span></span>
                                    <span class="sl-tajuk">{{ l.tajuk }}</span>
                                    <Transition name="pudar" mode="out-in">
                                        <span :key="l.ringkas" class="sl-ringkas">{{ l.ringkas }}</span>
                                    </Transition>
                                </span>
                                <svg class="sl-panah" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        :d="l.kunci === 'A' ? 'M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18' : 'M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3'" />
                                </svg>
                            </button>
                        </nav>

                        <!-- Panel meluncur ke tepi -->
                        <div class="pentas-langkah pt-3">
                            <Transition :name="arah === 'depan' ? 'geser-kiri' : 'geser-kanan'">
                                <div v-if="langkah === 'A'" key="A" class="panel">

                                    <div class="baris-baris">
                                        <!-- Pegawai dipilih (senarai dilipat) -->
                                        <Transition name="pilihan">
                                            <div v-if="!bukaSenarai && pegawaiDipilih" class="sel terpilih">
                                                <span class="min-w-0 flex-1">
                                                    <span
                                                        class="block truncate text-[15px] font-semibold tracking-[-0.01em] text-[#1C1A22] dark:text-[#EEEBFA]">{{
                                                        pegawaiDipilih.name }}</span>
                                                    <span
                                                        class="block truncate text-[13px] text-[#6B6675] dark:text-[#8F8AA8]">{{
                                                        namaBahagian(pegawaiDipilih.bahagian_id) }} · {{
                                                        pegawaiDipilih.gred }}</span>
                                                </span>
                                                <button type="button" class="butang-tukar tekan"
                                                    @click="tukarPegawai">Tukar</button>
                                            </div>
                                        </Transition>

                                        <!-- Carian (semua bahagian) -->
                                        <div v-show="bukaSenarai" class="sel py-2.5">
                                            <label class="cari">
                                                <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24"
                                                    stroke-width="2" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                                </svg>
                                                <span class="sr-only">Cari pegawai</span>
                                                <input ref="inputCari" v-model="carian" type="search"
                                                    placeholder="Cari nama pegawai di semua bahagian">
                                                <Transition name="pudar">
                                                    <span v-if="carianAktif"
                                                        class="shrink-0 text-[12px] tabular-nums text-[#9A95A3]">{{
                                                        hasilCarian.length }} keputusan</span>
                                                </Transition>
                                            </label>
                                        </div>

                                        <div class="lipat" :class="{ buka: bukaSenarai }"
                                            :inert="!bukaSenarai || undefined">
                                            <div>
                                                <!-- Hasil carian -->
                                                <div v-if="carianAktif" role="radiogroup"
                                                    aria-label="Hasil carian pegawai">
                                                    <div v-if="!hasilCarian.length" class="kosong">Tiada pegawai
                                                        sepadan.</div>
                                                    <div class="cip-pegawai-kotak">
                                                        <button v-for="(p, k) in hasilCarian" :key="p.nokp"
                                                            type="button" role="radio"
                                                            :aria-checked="form.pegawai_nokp === p.nokp"
                                                            :class="['cip-pegawai tekan masuk-baris', { dipilih: form.pegawai_nokp === p.nokp }]"
                                                            :style="{ '--k': Math.min(k, 16) }"
                                                            :title="`${p.name} · ${namaBahagian(p.bahagian_id)} · ${p.gred}${p.email ? '' : ' · Tiada e-mel'}`"
                                                            @click="pilihPegawai(p)"
                                                            @pointerenter="e => e.pointerType === 'mouse' && (intaiPegawai = p)"
                                                            @pointerleave="intaiPegawai = null">
                                                            <span class="cip-tanda" aria-hidden="true">
                                                                <svg viewBox="0 0 24 24" fill="none"
                                                                    stroke="currentColor" stroke-width="3.5">
                                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                                        d="m4.5 12.75 6 6 9-13.5" />
                                                                </svg>
                                                            </span>
                                                            <span class="cip-nama">{{ namaPendek(p.name) }}</span>
                                                            <span class="cip-gred">{{ carianAktif ?
                                                                namaBahagian(p.bahagian_id) : p.gred }}</span>
                                                            <span v-if="!p.email" class="titik bg-[#B42318]"
                                                                aria-label="Tiada e-mel"></span>
                                                        </button>
                                                    </div>
                                                </div>

                                                <!-- Bahagian: tekan, nama pegawai terus terbuka di bawahnya -->
                                                <div v-else>
                                                    <!-- Cip bahagian -->
                                                    <div class="cip-bhg-kotak" role="tablist" aria-label="Bahagian">
                                                        <button v-for="b in bahagians" :key="b.id" type="button"
                                                            role="tab" :aria-selected="bahagianBuka === b.id"
                                                            :title="`${b.nama} (${b.bilangan} pegawai)`"
                                                            :class="['cip-bhg tekan', { aktif: bahagianBuka === b.id, ada: bahagianId === b.id && !!pegawaiDipilih }]"
                                                            @click="bahagianBuka = b.id">
                                                            <span class="cip-bhg-titik" aria-hidden="true"></span>
                                                            {{ b.singkatan || b.nama }}
                                                        </button>
                                                    </div>

                                                    <!-- Nama pegawai bahagian dipilih -->
                                                    <Transition name="tukar-bhg" mode="out-in">
                                                        <div v-if="bahagianBuka" :key="bahagianBuka" class="bhg-pegawai"
                                                            role="radiogroup"
                                                            :aria-label="`Pegawai ${namaPenuhBahagian(bahagianBuka)}`">
                                                            <p class="bhg-kepala">
                                                                <span class="truncate">{{
                                                                    namaPenuhBahagian(bahagianBuka) }}</span>
                                                                <span class="shrink-0 tabular-nums">{{
                                                                    pegawaiUntuk(bahagianBuka).length }} pegawai</span>
                                                            </p>
                                                            <div v-if="!pegawaiUntuk(bahagianBuka).length"
                                                                class="kosong py-6">Tiada pegawai layak dalam bahagian
                                                                ini.</div>
                                                            <div class="cip-pegawai-kotak">
                                                                <button v-for="(p, k) in pegawaiUntuk(bahagianBuka)"
                                                                    :key="p.nokp" type="button" role="radio"
                                                                    :aria-checked="form.pegawai_nokp === p.nokp"
                                                                    :class="['cip-pegawai tekan masuk-baris', { dipilih: form.pegawai_nokp === p.nokp }]"
                                                                    :style="{ '--k': Math.min(k, 16) }"
                                                                    :title="form.pegawai_nokp === p.nokp ? 'Tekan sekali lagi untuk nyahpilih' : `${p.name} · ${p.jawatan} · ${p.gred}${p.email ? '' : ' · Tiada e-mel'}`"
                                                                    @click="pilihPegawai(p)"
                                                                    @pointerenter="e => e.pointerType === 'mouse' && (intaiPegawai = p)"
                                                                    @pointerleave="intaiPegawai = null">
                                                                    <span class="cip-tanda" aria-hidden="true">
                                                                        <svg viewBox="0 0 24 24" fill="none"
                                                                            stroke="currentColor" stroke-width="3.5">
                                                                            <path stroke-linecap="round"
                                                                                stroke-linejoin="round"
                                                                                d="m4.5 12.75 6 6 9-13.5" />
                                                                        </svg>
                                                                    </span>
                                                                    <span class="cip-nama">{{ namaPendek(p.name)
                                                                        }}</span>
                                                                    <span class="cip-gred">{{ carianAktif ?
                                                                        namaBahagian(p.bahagian_id) : p.gred }}</span>
                                                                    <span v-if="!p.email" class="titik bg-[#B42318]"
                                                                        aria-label="Tiada e-mel"></span>
                                                                </button>
                                                            </div>
                                                        </div>
                                                        <div v-else key="kosong" class="kosong kosong-rapat">Pilih
                                                            bahagian untuk melihat pegawai.</div>
                                                    </Transition>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <p v-if="pegawaiDipilih && !pegawaiDipilih.email"
                                        class="kaki text-[#B42318] dark:text-[#FCA5A5]">
                                        <span class="titik bg-[#B42318]"></span>Pegawai ini tiada e-mel dalam rekod
                                        personel. E-mel jadual tidak akan dihantar.
                                    </p>
                                </div>
                                <div v-else key="B" class="panel">

                                    <div class="baris-baris">
                                        <!-- Aras -->
                                        <div v-if="arasTunggal" class="sel">
                                            <span class="sel-label">Aras</span>
                                            <span
                                                class="ml-auto inline-flex items-center gap-1.5 text-[15px] text-[#6B6675] dark:text-[#8F8AA8]">
                                                Aras {{ form.aras }}
                                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                                    stroke="currentColor" aria-label="Dikunci">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                                </svg>
                                            </span>
                                        </div>
                                        <div v-else class="sel sel-pil">
                                            <span class="sel-label">Aras</span>
                                            <div class="cip-baris" role="radiogroup" aria-label="Aras">
                                                <button v-for="ar in senaraiAras" :key="ar" type="button" role="radio"
                                                    :aria-checked="form.aras === ar"
                                                    :class="['cip-bhg tekan', { aktif: form.aras === ar }]"
                                                    @click="form.aras = ar">
                                                    <span class="cip-bhg-titik" aria-hidden="true"></span>Aras {{ ar }}
                                                </button>
                                            </div>
                                            <input :value="form.aras" required tabindex="-1" aria-hidden="true"
                                                class="input-tersembunyi">
                                        </div>

                                        <!-- HARIAN -->
                                        <div v-if="!isMingguan" class="sel sel-tarikh">
                                            <div class="flex w-full items-center gap-3">
                                                <span class="sel-label">Tarikh tugas</span>
                                                <div class="medan-tarikh ml-auto">
                                                    <InputTarikh v-model="form.tarikh" placeholder="Tarikh lain"
                                                        required />
                                                </div>
                                            </div>
                                            <div class="jalur" role="listbox" aria-label="Pilih tarikh pantas">
                                                <button v-for="h in hariPilihan" :key="h.ymd" type="button"
                                                    role="option" :aria-selected="form.tarikh === h.ymd"
                                                    @click="form.tarikh = h.ymd"
                                                    @pointerenter="e => e.pointerType === 'mouse' && (intaiTarikh = h.ymd)"
                                                    @pointerleave="intaiTarikh = ''"
                                                    :class="['hari tekan', { pilih: form.tarikh === h.ymd, rehat: h.rehat }]">
                                                    <span class="hari-nama">{{ h.hari }}</span>
                                                    <span class="hari-hb">{{ h.hb }}</span>
                                                    <span class="hari-bulan">{{ h.bulan }}</span>
                                                </button>
                                                <span v-if="tarikhLuarJalur" class="hari pilih hari-lain">
                                                    <span class="hari-nama">Dipilih</span>
                                                    <span class="hari-hb">{{ tarikhPentas?.hb }}</span>
                                                    <span class="hari-bulan">{{ tarikhPentas?.bulan?.split(' ')[0]
                                                        }}</span>
                                                </span>
                                            </div>
                                        </div>

                                        <!-- MINGGUAN: pilih minggu terus, tarikh mula/tamat, bulan & minggu diisi automatik -->
                                        <div v-if="isMingguan" class="sel sel-tarikh">
                                            <div class="flex w-full items-center gap-3">
                                                <span class="sel-label">Minggu bertugas</span>
                                                <div class="medan-tarikh ml-auto">
                                                    <InputTarikh v-model="form.tarikh_mula" placeholder="Minggu lain"
                                                        required />
                                                </div>
                                            </div>
                                            <div class="jalur" role="listbox" aria-label="Pilih minggu pantas">
                                                <button v-for="m in mingguPilihan" :key="m.ymd" type="button"
                                                    role="option" :aria-selected="form.tarikh_mula === m.ymd"
                                                    @click="form.tarikh_mula = m.ymd"
                                                    :class="['hari hari-minggu tekan', { pilih: form.tarikh_mula === m.ymd }]">
                                                    <span class="hari-nama">{{ m.label }}</span>
                                                    <span class="hari-hb">{{ m.julat }}</span>
                                                    <span class="hari-bulan">{{ m.bulan }}</span>
                                                </button>
                                                <span v-if="mingguLuarJalur" class="hari hari-minggu pilih hari-lain">
                                                    <span class="hari-nama">Dipilih</span>
                                                    <span class="hari-hb">{{ julatDipilih }}</span>
                                                    <span class="hari-bulan">{{ tarikhPentas?.bulan?.split(' ')[0]
                                                        }}</span>
                                                </span>
                                            </div>
                                            <Transition name="pudar" mode="out-in">
                                                <p v-if="form.tarikh_mula" :key="form.tarikh_mula" class="nota-minggu">
                                                    <span class="titik bg-[var(--aksen)]"></span>
                                                    {{ form.minggu }}, Isnin {{ ddmmyyyy(form.tarikh_mula) }} hingga
                                                    Jumaat {{ ddmmyyyy(form.tarikh_tamat) }}
                                                </p>
                                            </Transition>
                                        </div>

                                        <!-- Pegawai ganti -->
                                        <div class="sel sel-pil">
                                            <span class="sel-label">Pegawai ganti <span
                                                    class="font-normal text-[#9A95A3]">(pilihan)</span></span>
                                            <div v-if="bahagianId" class="cip-baris" role="radiogroup"
                                                aria-label="Pegawai ganti">
                                                <button type="button" role="radio"
                                                    :aria-checked="!form.pegawai_ganti_nokp"
                                                    :class="['cip-bhg tekan', { aktif: !form.pegawai_ganti_nokp }]"
                                                    @click="form.pegawai_ganti_nokp = ''">
                                                    <span class="cip-bhg-titik" aria-hidden="true"></span>Tiada
                                                </button>
                                                <button v-for="p in senaraiGanti" :key="p.nokp" type="button"
                                                    role="radio" :aria-checked="form.pegawai_ganti_nokp === p.nokp"
                                                    :class="['cip-bhg tekan', { aktif: form.pegawai_ganti_nokp === p.nokp }]"
                                                    :title="`${p.name} · ${p.jawatan} · ${p.gred}`"
                                                    @click="form.pegawai_ganti_nokp = p.nokp">
                                                    <span class="cip-bhg-titik" aria-hidden="true"></span>{{
                                                    namaPendek(p.name) }}
                                                </button>
                                            </div>
                                            <p v-else class="text-[14px] text-[#9A95A3]">Pilih pegawai bertugas dahulu.
                                            </p>
                                        </div>

                                        <!-- E-mel (mod edit) -->
                                        <label v-if="isEdit" class="sel cursor-pointer">
                                            <span class="sel-label">Hantar e-mel makluman kemas kini</span>
                                            <input v-model="form.hantar_emel" type="checkbox" class="suis ml-auto">
                                        </label>
                                    </div>
                                </div>
                            </Transition>
                        </div>
                    </section>

                    <!-- Bar tindakan (lut sinar, melekat di bawah) -->
                    <div class="bar-tindakan masuk" style="--tunda: 280ms">
                        <p class="flex min-w-0 items-center gap-2 text-[13px] text-[#6B6675] dark:text-[#8F8AA8]">
                            <template v-if="isEdit">
                                <span class="titik" :class="form.hantar_emel ? 'bg-[#1F7A4D]' : 'bg-[#9A95A3]'"></span>
                                <span class="truncate">{{ form.hantar_emel ? 'E-mel kemas kini akan dihantar' : 'Tiada e-mel dihantar' }}</span>
                            </template>
                            <template v-else>
                                <span class="titik bg-[#1F7A4D]"></span>
                                <span class="truncate">E-mel makluman akan dihantar kepada pegawai</span>
                            </template>
                        </p>
                        <div class="ml-auto flex shrink-0 items-center gap-1.5">
                            <Link v-if="langkah === 'A'" href="/pka/jadual" class="butang butang-batal tekan">Batal
                            </Link>
                            <button v-else type="button" class="butang butang-batal tekan" @click="keLangkah('A')">
                                <svg class="anak-panah-balik size-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                                </svg>
                                Kembali
                            </button>
                            <button v-if="langkah === 'A'" type="button" :disabled="!langkahA"
                                class="butang butang-utama tekan" @click="keLangkah('B')">
                                <span>Seterusnya</span>
                                <svg class="anak-panah size-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                </svg>
                            </button>
                            <button v-else type="submit" :disabled="form.processing || !form.pegawai_nokp"
                                class="butang butang-utama tekan">
                                <span>{{ form.processing ? 'Menyimpan…' : isEdit ? 'Kemas kini jadual' : 'Simpan jadual'
                                    }}</span>
                                <svg v-if="!form.processing" class="anak-panah size-4" fill="none" viewBox="0 0 24 24"
                                    stroke-width="2" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- ================= PRATONTON (pentas + helaian bertindan) ================= -->
                <aside class="kad kad-pratonton masuk lg:sticky lg:top-4" :class="{ sedia: lengkap }"
                    style="--tunda: 160ms">
                    <div class="pentas">
                        <span class="helai-belakang helai-1"></span>
                        <span class="helai-belakang helai-2"></span>

                        <div class="helai-depan" :class="{ intai: sedangIntai }">
                            <Transition name="pudar"><span v-if="sedangIntai" class="lencana-intai">Pratonton</span>
                            </Transition>
                            <!-- Blok tarikh + pegawai (gaya ilustrasi kad pilihan) -->
                            <div class="flex items-start gap-3">
                                <div class="blok-tarikh">
                                    <Transition name="pudar" mode="out-in">
                                        <div :key="tarikhPentasPapar?.hb ?? 'kosong'">
                                            <p
                                                class="text-[10px] font-semibold uppercase tracking-[0.08em] text-[var(--aksen)]">
                                                {{
                                                tarikhPentasPapar?.hari ?? 'Hari' }}</p>
                                            <p
                                                class="-mt-0.5 text-[30px] font-semibold leading-none tracking-[-0.04em] tabular-nums text-[#1C1A22]">
                                                {{ tarikhPentasPapar?.hb ?? '—' }}</p>
                                            <p class="mt-0.5 text-[9px] font-medium text-[#9A95A3]">{{
                                                tarikhPentasPapar?.bulan ?? '' }}
                                            </p>
                                        </div>
                                    </Transition>
                                </div>
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <!-- Pegawai bertugas -->
                                    <Transition name="pudar" mode="out-in">
                                        <div :key="pegawaiPapar?.nokp || 'tiada'" class="syif">
                                            <span class="syif-bar"></span>
                                            <span class="min-w-0 flex-1">
                                                <span v-if="pegawaiPapar"
                                                    class="block truncate text-[11px] font-semibold text-[#1C1A22]">{{
                                                    pegawaiPapar.name
                                                    }}</span>
                                                <span v-else
                                                    class="block h-1.5 w-16 rounded-full bg-[#1C1A22]/20"></span>
                                                <span class="mt-0.5 block truncate text-[9px] text-[#9A95A3]">{{
                                                    pegawaiPapar ?
                                                    `${pegawaiPapar.jawatan} · ${pegawaiPapar.gred}` : 'Pegawai bertugas' }}</span>
                                            </span>
                                        </div>
                                    </Transition>
                                    <!-- Pegawai ganti -->
                                    <div class="syif syif-ganti">
                                        <span class="syif-bar"></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-[11px] font-medium text-[#3A3546]">{{
                                                pegawaiGanti?.name ??
                                                'Tiada ganti' }}</span>
                                            <span class="mt-0.5 block text-[9px] text-[#9A95A3]">Pegawai ganti</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Slip rasmi -->
                            <dl class="slip mt-3">
                                <div>
                                    <dt>Tarikh</dt>
                                    <dd class="tabular-nums">{{ tarikhPratonton || '—' }}</dd>
                                </div>
                                <div v-if="isMingguan && form.minggu">
                                    <dt>Minggu</dt>
                                    <dd>{{ form.minggu }}</dd>
                                </div>
                                <div>
                                    <dt>Aras</dt>
                                    <dd>{{ form.aras || '—' }}</dd>
                                </div>
                                <div>
                                    <dt>Bahagian</dt>
                                    <dd class="min-w-0 truncate">{{ bahagianDipilih?.singkatan || bahagianDipilih?.nama
                                        || '—' }}</dd>
                                </div>
                                <div>
                                    <dt>E-mel</dt>
                                    <dd class="min-w-0 truncate">{{ pegawaiPapar?.email || '—' }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <div class="isi">
                        <p class="label"><span class="titik bg-[var(--aksen)]"></span>Pratonton</p>
                        <h2 class="tajuk">Slip jadual {{ isMingguan ? 'mingguan' : 'harian' }}</h2>
                        <p class="huraian">Dikemas kini serta-merta. Disediakan oleh {{ pengguna?.name ?? 'PKA' }}{{
                            form.aras ? `, Aras ${form.aras}` : '' }}.</p>

                        <!-- Kemajuan -->
                        <div class="mt-4">
                            <div class="flex items-center justify-between text-[12px]">
                                <span class="font-medium text-[#3A3546] dark:text-[#C9C4DE]">
                                    <Transition name="pudar" mode="out-in"><span :key="lengkap">{{ lengkap ? 'Sedia disimpan' :
                                            'Maklumat diperlukan' }}</span></Transition>
                                </span>
                                <span class="tabular-nums text-[#6B6675] dark:text-[#8F8AA8]">{{ bilLengkap }}/{{
                                    semakan.length
                                    }}</span>
                            </div>
                            <div class="trek mt-2" role="progressbar" :aria-valuenow="bilLengkap" aria-valuemin="0"
                                :aria-valuemax="semakan.length">
                                <span class="trek-isi"
                                    :style="{ transform: `scaleX(${bilLengkap / semakan.length})` }"></span>
                            </div>
                            <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5">
                                <li v-for="s in semakan" :key="s.label" class="cip" :class="{ ok: s.ok }">
                                    <span class="cip-titik" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                    </span>
                                    {{ s.label }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </aside>

                <!-- ================= PRATONTON LAMPIRAN RASMI (langsung) ================= -->
                <section class="lg:col-span-2 xl:col-span-1 kad kad-lampiran masuk" style="--tunda: 220ms">
                    <header class="lampiran-kepala">
                        <div class="min-w-0">
                            <p class="label"><span class="titik bg-[var(--aksen)]"></span>Pratonton {{ isMingguan ?
                                'Lampiran B' :
                                'Lampiran A' }}</p>
                            <h2 class="tajuk">{{ labelBulanPapar }}</h2>
                            <p class="huraian truncate">
                                {{ namaBahagianLampiran || 'Pilih pegawai dahulu' }}{{ form.aras ? ` · Aras ${form.aras}` : '' }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button type="button" class="nav-bulan tekan" @click="tukarBulan(-1)"
                                aria-label="Bulan sebelum">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 19.5 8.25 12l7.5-7.5" />
                                </svg>
                            </button>
                            <button type="button" class="nav-bulan tekan" @click="tukarBulan(1)"
                                aria-label="Bulan seterusnya">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </button>
                            <button type="button" class="butang-ikon-saiz tekan" :aria-pressed="besarkanLampiran"
                                :aria-label="besarkanLampiran ? 'Muat skrin' : 'Saiz penuh'"
                                :title="besarkanLampiran ? 'Muat skrin' : 'Saiz penuh'"
                                @click="besarkanLampiran = !besarkanLampiran">
                                <!-- Silang-pudar: ikon besarkan <-> kecilkan -->
                                <svg class="ikon-saiz" :class="{ tampak: !besarkanLampiran }" fill="none"
                                    viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                                </svg>
                                <svg class="ikon-saiz" :class="{ tampak: besarkanLampiran }" fill="none"
                                    viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 9V4.5M9 9H4.5M9 9 3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5 5.25 5.25" />
                                </svg>
                            </button>
                            <a :href="urlLihatPenuh" target="_blank" rel="noopener" class="butang-buka tekan">
                                Paparan penuh
                                <svg class="anak-panah size-4" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                </svg>
                            </a>
                        </div>
                    </header>

                    <div ref="pentasLampiran" class="pentas pentas-lampiran">
                        <Transition name="pudar" mode="out-in">
                            <div :key="`${bulanPapar}-${bahagianLampiran}`" class="kertas-bingkai"
                                :style="{ height: tinggiKertas ? `${tinggiKertas}px` : null }">
                                <div ref="kertasEl" class="kertas"
                                    :style="{ transform: `translateX(-50%) scale(${skalaKertas})` }">
                                    <p class="k-ruj">Ruj.: KPN.BKP.PA.100-1/7/1 (3)</p>
                                    <p class="k-lampiran">LAMPIRAN {{ isMingguan ? 'B' : 'A' }}</p>
                                    <p class="k-tajuk">{{ isMingguan ? 'JADUAL PEGAWAI BERTUGAS' : 'JADUAL SISTEM PEGAWAI BERTUGAS'
                                        }}<br>KEMENTERIAN PERPADUAN NEGARA</p>

                                    <table class="k-medan">
                                        <tr>
                                            <td class="k-label">Bahagian/ Unit</td>
                                            <td class="k-titik">:</td>
                                            <td class="k-isi">{{ namaBahagianLampiran.toUpperCase() }}</td>
                                        </tr>
                                        <tr>
                                            <td class="k-label">Aras</td>
                                            <td class="k-titik">:</td>
                                            <td class="k-isi">{{ form.aras }}</td>
                                        </tr>
                                    </table>

                                    <table class="k-kotak">
                                        <tr>
                                            <td colspan="2">JADUAL BERTUGAS (PENGGILIRAN SECARA {{ isMingguan ?
                                                'MINGGUAN' : 'HARIAN'
                                                }})</td>
                                        </tr>
                                        <tr>
                                            <td class="w-[60px] border-r-0">BULAN</td>
                                            <td class="border-l-0">: &nbsp;{{ labelBulanPapar.toUpperCase() }}</td>
                                        </tr>
                                    </table>

                                    <table class="k-jadual" :class="{ 'k-b': isMingguan }">
                                        <thead>
                                            <tr>
                                                <th rowspan="2" :style="{ width: isMingguan ? '84px' : '40px' }">{{
                                                    isMingguan ?
                                                    'MINGGU' : 'BIL' }}</th>
                                                <th rowspan="2" :style="{ width: isMingguan ? '150px' : '140px' }">
                                                    TARIKH</th>
                                                <th colspan="2">MAKLUMAT PEGAWAI BERTUGAS</th>
                                            </tr>
                                            <tr>
                                                <th class="k-sub">Nama Pegawai / Jawatan</th>
                                                <th class="k-sub" style="width: 100px;">No. Telefon</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(r, i) in barisLampiran" :key="r.kunci"
                                                :class="{ 'k-draf': r.pegawai.some(x => x.draf), 'k-pilih': r.boleh }"
                                                @click="r.boleh && pilihBarisLampiran(r)">
                                                <td :class="isMingguan ? 'k-minggu' : 'k-bil'">{{ isMingguan ? r.minggu
                                                    : `${i + 1}.` }}
                                                </td>
                                                <td class="k-tarikh">{{ r.tarikh }}</td>
                                                <td>
                                                    <div v-for="x in r.pegawai" :key="x.id" class="k-pegawai">
                                                        {{ x.nama }}<span v-if="x.jawatan" class="k-jawatan"> / {{
                                                            x.jawatan }}<template v-if="x.gred"> ({{ x.gred
                                                                }})</template></span>
                                                        <span v-if="x.draf"
                                                            class="lencana-baru ml-1.5 align-middle">Baru</span>
                                                        <div v-if="x.ganti" class="k-ganti">Pengganti: {{ x.ganti }}
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div v-for="x in r.pegawai" :key="x.id" class="k-pegawai">{{
                                                        x.telefon || '' }}
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>

                                    <p class="k-disediakan">Jadual disediakan oleh: Pegawai Keselamatan Aras (PKA)</p>
                                </div>
                            </div>
                        </Transition>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* ---------- Tema (selari kad pilihan) ---------- */
.tema-ungu {
    --aksen: #7A3FD1;
    --aksen-kuat: #6B33C2;
    --aksen-lembut: rgba(122, 63, 209, .1);
    --pentas: #EDE6FC;
    --helai-1: #C4B5FD;
    --helai-2: #DDD6FE;
}

.tema-oren {
    --aksen: #EA580C;
    --aksen-kuat: #C2410C;
    --aksen-lembut: rgba(234, 88, 12, .1);
    --pentas: #FFEEDF;
    --helai-1: #FDBA74;
    --helai-2: #FED7AA;
}

:global(.dark) .tema-ungu {
    --aksen: #B48CFF;
    --aksen-kuat: #C4A3FF;
    --aksen-lembut: rgba(180, 140, 255, .14);
    --pentas: #221D35;
}

:global(.dark) .tema-oren {
    --aksen: #FB923C;
    --aksen-kuat: #FDBA74;
    --aksen-lembut: rgba(251, 146, 60, .14);
    --pentas: #2A1F1A;
}

/* ---------- Tajuk: perkataan naik dari topeng ---------- */
.tajuk-halaman {
    font-size: 28px;
    font-weight: 600;
    line-height: 1.15;
    letter-spacing: -0.025em;
    color: #1C1A22;
}

.dark .tajuk-halaman {
    color: #EEEBFA;
}

.topeng {
    display: inline-block;
    overflow: hidden;
    padding-bottom: .1em;
    margin-bottom: -.1em;
    vertical-align: bottom;
}

.topeng+.topeng {
    margin-left: .25em;
}

.kata {
    display: inline-block;
    animation: kataNaik 700ms cubic-bezier(.16, 1, .3, 1) both;
    animation-delay: calc(var(--i) * 80ms);
}

@keyframes kataNaik {
    from {
        transform: translateY(105%);
    }

    to {
        transform: none;
    }
}

/* ---------- Masuk berperingkat ---------- */
.masuk {
    animation: masuk 460ms cubic-bezier(.2, 0, 0, 1) both;
    animation-delay: var(--tunda, 0ms);
}

@keyframes masuk {
    from {
        opacity: 0;
        transform: translateY(12px);
        filter: blur(4px);
    }

    to {
        opacity: 1;
        transform: none;
        filter: none;
    }
}

/* ---------- Kawalan bersegmen ---------- */
.segmen {
    display: inline-flex;
    padding: 3px;
    border-radius: 12px;
    background: rgba(255, 255, 255, .6);
    -webkit-backdrop-filter: blur(20px) saturate(180%);
    backdrop-filter: blur(20px) saturate(180%);
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .06);
}

.segmen-item {
    min-width: 96px;
    padding: 7px 16px;
    border-radius: 9px;
    text-align: center;
    font-size: 13px;
    font-weight: 500;
    color: #6B6675;
}

.segmen-item:hover:not(.aktif) {
    color: #1C1A22;
}

.segmen-item.aktif {
    background: #fff;
    font-weight: 600;
    color: var(--aksen);
    box-shadow: 0 1px 2px rgba(28, 26, 34, .08), 0 4px 10px -4px rgba(28, 26, 34, .15);
}

.segmen-item:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 1px;
}

.dark .segmen {
    background: rgba(255, 255, 255, .06);
}

.dark .segmen-item {
    color: #A9A4C0;
}

.dark .segmen-item.aktif {
    background: rgba(255, 255, 255, .12);
}

/* ---------- Kad (sama bentuk kad pilihan) ---------- */
.kad {
    position: relative;
    border-radius: 28px;
    background: #fff;
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .05), 0 1px 2px rgba(28, 26, 34, .04);
    transition: box-shadow 300ms cubic-bezier(.2, 0, 0, 1);
}

.kad:focus-within {
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .06), 0 18px 36px -24px rgba(28, 26, 34, .28);
}

.dark .kad {
    background: #1A1826;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .06);
}

.kepala {
    padding: 24px 24px 16px;
}

.label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 500;
    color: var(--aksen);
}

.tajuk {
    margin-top: 6px;
    font-size: 20px;
    font-weight: 600;
    line-height: 1.2;
    letter-spacing: -0.02em;
    color: #1C1A22;
}

.huraian {
    margin-top: 6px;
    font-size: 14px;
    line-height: 1.55;
    color: #6B6675;
    text-wrap: pretty;
}

.dark .tajuk {
    color: #EEEBFA;
}

.dark .huraian {
    color: #A9A4C0;
}

.kaki {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 0 24px 18px;
    font-size: 12px;
}

/* Lencana langkah: huruf -> tanda semak (silang-pudar, tanpa lantunan) */
.lencana {
    position: relative;
    display: grid;
    place-items: center;
    width: 20px;
    height: 20px;
    border-radius: 999px;
    background: var(--aksen-lembut);
    color: var(--aksen);
    transition: background-color 300ms cubic-bezier(.2, 0, 0, 1), color 300ms ease;
}

.lencana.siap {
    background: var(--aksen);
    color: #fff;
}

.lencana-huruf,
.lencana-semak {
    grid-area: 1 / 1;
    transition: opacity 300ms cubic-bezier(.2, 0, 0, 1), transform 300ms cubic-bezier(.2, 0, 0, 1), filter 300ms cubic-bezier(.2, 0, 0, 1);
}

.lencana-huruf {
    font-size: 11px;
    font-weight: 700;
}

.lencana-semak {
    width: 11px;
    height: 11px;
    opacity: 0;
    transform: scale(.25);
    filter: blur(4px);
}

.siap .lencana-huruf {
    opacity: 0;
    transform: scale(.25);
    filter: blur(4px);
}

.siap .lencana-semak {
    opacity: 1;
    transform: none;
    filter: none;
}

.dark .lencana.siap {
    color: #1A1826;
}

/* ---------- Baris (sel) ---------- */
.baris-baris {
    position: relative;
    margin: 0 8px 8px;
    border-radius: 20px;
    background: #FAF9FC;
}

.dark .baris-baris {
    background: rgba(255, 255, 255, .03);
}

.sel {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 50px;
    padding: 0 16px;
}

.sel+.sel::before,
.baris-baris>.senarai::before {
    content: '';
    position: absolute;
    top: 0;
    left: 16px;
    right: 0;
    height: 1px;
    background: rgba(60, 60, 67, .14);
    transform: scaleY(.5);
    transform-origin: top;
}

.senarai .sel.baris+.sel.baris::before {
    left: 64px;
}

.baris-baris>.senarai {
    position: relative;
}

.dark .sel+.sel::before,
.dark .baris-baris>.senarai::before {
    background: rgba(255, 255, 255, .12);
}

.sel-label {
    flex-shrink: 0;
    font-size: 15px;
    letter-spacing: -0.01em;
    color: #1C1A22;
}

.dark .sel-label {
    color: #EEEBFA;
}

.kawalan-pilih {
    appearance: none;
    min-width: 0;
    width: 100%;
    padding: 12px 22px 12px 0;
    border: 0;
    background: transparent none;
    text-align: right;
    text-align-last: right;
    text-overflow: ellipsis;
    font-size: 15px;
    color: #6B6675;
    cursor: pointer;
}

.kawalan-pilih:focus {
    outline: none;
    box-shadow: none;
}

.kawalan-pilih:disabled {
    cursor: not-allowed;
    color: #B9B4C4;
}

.dark .kawalan-pilih {
    color: #A9A4C0;
}

.dark .kawalan-pilih option {
    background: #1C1B26;
    color: #EEEBFA;
}

.chevron {
    pointer-events: none;
    position: absolute;
    right: 0;
    width: 16px;
    height: 16px;
    color: #9A95A3;
}

.sel:has(select:focus-visible),
.baris:has(input:focus-visible) {
    box-shadow: inset 0 0 0 2px var(--aksen);
    border-radius: 14px;
}

/* Carian */
.cari {
    display: flex;
    flex: 1;
    align-items: center;
    gap: 6px;
    height: 38px;
    padding: 0 12px;
    border-radius: 12px;
    background: #fff;
    color: #8E8A96;
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .07);
    transition: box-shadow 200ms cubic-bezier(.2, 0, 0, 1);
}

.cari:has(input:focus-visible) {
    box-shadow: inset 0 0 0 1.5px var(--aksen), 0 0 0 4px var(--aksen-lembut);
    color: var(--aksen);
}

.cari input {
    flex: 1;
    min-width: 0;
    border: 0;
    padding: 0;
    background: transparent;
    font-size: 15px;
    color: #1C1A22;
}

.cari input::placeholder {
    color: #8E8A96;
}

.cari input:focus {
    outline: none;
    box-shadow: none;
}

.cari.mati {
    opacity: .5;
}

.dark .cari {
    background: rgba(255, 255, 255, .05);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08);
}

.dark .cari input {
    color: #EEEBFA;
}

.butang-teks {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    min-height: 32px;
    padding: 0 8px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    color: var(--aksen);
}

.butang-teks:hover:not(:disabled) {
    background: var(--aksen-lembut);
}

.butang-teks:disabled {
    opacity: .4;
}

.butang-teks:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 1px;
}

/* Menu susun */
.menu {
    position: absolute;
    right: 0;
    top: 100%;
    z-index: 40;
    width: 240px;
    margin-top: 6px;
    padding: 6px;
    border-radius: 16px;
    background: rgba(255, 255, 255, .82);
    -webkit-backdrop-filter: blur(30px) saturate(180%);
    backdrop-filter: blur(30px) saturate(180%);
    box-shadow: 0 0 0 .5px rgba(0, 0, 0, .12), 0 12px 32px -10px rgba(28, 26, 34, .3);
    transform-origin: top right;
}

.menu-item {
    display: flex;
    width: 100%;
    align-items: center;
    gap: 8px;
    min-height: 36px;
    padding: 0 10px 0 6px;
    border-radius: 10px;
    text-align: left;
    font-size: 14px;
    color: #1C1A22;
}

.menu-item:hover {
    background: rgba(118, 118, 128, .12);
}

.menu-garis {
    height: 1px;
    margin: 6px 4px;
    background: rgba(60, 60, 67, .14);
}

.dark .menu {
    background: rgba(40, 38, 54, .82);
    box-shadow: 0 0 0 .5px rgba(255, 255, 255, .12), 0 12px 32px -10px rgba(0, 0, 0, .6);
}

.dark .menu-item {
    color: #EEEBFA;
}

.dark .menu-garis {
    background: rgba(255, 255, 255, .1);
}

.menu-enter-active {
    transition: opacity 180ms cubic-bezier(.2, 0, 0, 1), transform 180ms cubic-bezier(.2, 0, 0, 1);
}

.menu-leave-active {
    transition: opacity 120ms ease-in, transform 120ms ease-in;
}

.menu-enter-from,
.menu-leave-to {
    opacity: 0;
    transform: scale(.94);
}

.semak {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 18px;
    height: 18px;
    color: var(--aksen);
}

.semak svg {
    width: 100%;
    height: 100%;
    opacity: 0;
    transform: scale(.25);
    filter: blur(4px);
    transition: opacity 300ms cubic-bezier(.2, 0, 0, 1), transform 300ms cubic-bezier(.2, 0, 0, 1), filter 300ms cubic-bezier(.2, 0, 0, 1);
}

.semak.ada svg {
    opacity: 1;
    transform: none;
    filter: none;
}

/* ---------- Senarai pegawai ---------- */
.senarai {
    max-height: 344px;
    overflow-y: auto;
    overscroll-behavior: contain;
}

.baris {
    min-height: 60px;
    padding-top: 8px;
    padding-bottom: 8px;
    cursor: pointer;
    transition: background-color 200ms ease;
}

.baris .nama {
    font-size: 15px;
    font-weight: 500;
    letter-spacing: -0.01em;
    color: #1C1A22;
    transition: color 200ms ease;
}

.baris:hover {
    background: rgba(118, 118, 128, .05);
}

.baris:active {
    background: rgba(118, 118, 128, .12);
    transition-duration: 0ms;
}

.baris.dipilih {
    background: var(--aksen-lembut);
}

.baris.dipilih .nama {
    font-weight: 600;
    color: var(--aksen);
}

.dark .baris .nama {
    color: #EEEBFA;
}

.dark .baris.dipilih .nama {
    color: var(--aksen);
}

/* Avatar: inisial -> semak */
.avatar {
    position: relative;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    border-radius: 999px;
    background: #fff;
    color: var(--warna);
    font-size: 12px;
    font-weight: 600;
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--warna) 22%, transparent);
    transition: background-color 300ms cubic-bezier(.2, 0, 0, 1), color 300ms ease, box-shadow 300ms ease, transform 150ms ease-out;
}

.baris:active .avatar {
    transform: scale(.96);
}

.avatar-teks,
.avatar-semak {
    grid-area: 1 / 1;
    transition: opacity 300ms cubic-bezier(.2, 0, 0, 1), transform 300ms cubic-bezier(.2, 0, 0, 1), filter 300ms cubic-bezier(.2, 0, 0, 1);
}

.avatar-semak {
    width: 16px;
    height: 16px;
    opacity: 0;
    transform: scale(.25);
    filter: blur(4px);
}

.dipilih .avatar {
    background: var(--aksen);
    color: #fff;
    box-shadow: none;
}

.dipilih .avatar-teks {
    opacity: 0;
    transform: scale(.25);
    filter: blur(4px);
}

.dipilih .avatar-semak {
    opacity: 1;
    transform: none;
    filter: none;
}

.dark .avatar {
    background: rgba(255, 255, 255, .06);
}

.dark .dipilih .avatar {
    background: var(--aksen);
    color: #1A1826;
}

.kosong {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
    padding: 40px 16px;
    text-align: center;
    font-size: 14px;
    color: #9A95A3;
}

.kosong-ikon {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 999px;
    background: var(--aksen-lembut);
    color: var(--aksen);
}

/* ---------- Notis ---------- */
.notis {
    display: flex;
    gap: 10px;
    padding: 14px 18px;
    border-radius: 20px;
    background: #fff;
    font-size: 14px;
    line-height: 20px;
    color: #1C1A22;
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .05);
}

.notis .titik {
    margin-top: 7px;
}

.dark .notis {
    background: #1A1826;
    color: #EEEBFA;
}

.titik {
    flex-shrink: 0;
    width: 6px;
    height: 6px;
    border-radius: 999px;
}

/* ---------- Suis iOS ---------- */
.suis {
    appearance: none;
    position: relative;
    flex-shrink: 0;
    width: 44px;
    height: 26px;
    border-radius: 999px;
    border: 0;
    background: rgba(120, 120, 128, .16);
    cursor: pointer;
    transition: background-color 200ms cubic-bezier(.2, 0, 0, 1);
}

.suis::after {
    content: '';
    position: absolute;
    top: 2px;
    left: 2px;
    width: 22px;
    height: 22px;
    border-radius: 999px;
    background: #fff;
    box-shadow: 0 3px 8px rgba(0, 0, 0, .15), 0 1px 1px rgba(0, 0, 0, .06);
    transition: transform 250ms cubic-bezier(.2, 0, 0, 1), width 150ms ease;
}

.suis:active::after {
    width: 26px;
}

.suis:checked {
    background: #34C759;
}

.suis:checked::after {
    transform: translateX(18px);
}

.suis:checked:active::after {
    transform: translateX(14px);
}

.suis:focus {
    outline: none;
    box-shadow: none;
}

.suis:focus-visible {
    box-shadow: 0 0 0 3px var(--aksen-lembut);
}

.dark .suis {
    background: rgba(120, 120, 128, .32);
}

/* ---------- Bar tindakan ---------- */
.bar-tindakan {
    position: sticky;
    bottom: 16px;
    z-index: 20;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    padding: 10px 10px 10px 20px;
    border-radius: 22px;
    background: rgba(255, 255, 255, .72);
    -webkit-backdrop-filter: blur(30px) saturate(180%);
    backdrop-filter: blur(30px) saturate(180%);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .6), 0 0 0 .5px rgba(0, 0, 0, .06), 0 10px 28px -14px rgba(28, 26, 34, .3);
}

.dark .bar-tindakan {
    background: rgba(26, 24, 38, .72);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08), 0 10px 28px -14px rgba(0, 0, 0, .6);
}

.butang {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 44px;
    padding: 0 18px;
    border-radius: 14px;
    font-size: 15px;
    font-weight: 600;
    letter-spacing: -0.01em;
}

.butang:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 2px;
}

.butang-batal {
    font-weight: 500;
    color: #6B6675;
}

.butang-batal:hover {
    background: rgba(118, 118, 128, .1);
    color: #1C1A22;
}

.dark .butang-batal {
    color: #A9A4C0;
}

.dark .butang-batal:hover {
    color: #fff;
}

.butang-utama {
    min-width: 160px;
    background: var(--aksen);
    color: #fff;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .22);
}

.butang-utama:hover:not(:disabled) {
    background: var(--aksen-kuat);
}

.butang-utama:disabled {
    opacity: .4;
    cursor: not-allowed;
}

.dark .butang-utama {
    color: #1A1826;
}

.anak-panah {
    transition: transform 220ms cubic-bezier(.2, 0, 0, 1);
}

.butang-utama:hover:not(:disabled) .anak-panah {
    transform: translateX(3px);
}

.tekan {
    transition-property: transform, background-color, color, opacity;
    transition-duration: 150ms;
    transition-timing-function: ease-out;
}

.tekan:active:not(:disabled) {
    transform: scale(.96);
}

/* ---------- Medan tarikh dalam baris ---------- */
.medan-tarikh :deep(> div) {
    margin-top: 0;
}

.medan-tarikh :deep(> div > button) {
    flex-direction: row-reverse;
    justify-content: flex-start;
    gap: 6px;
    min-height: 40px;
    padding: 0 0 0 8px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    box-shadow: none;
    font-size: 15px;
}

.medan-tarikh :deep(> div > button > span) {
    color: #6B6675;
}

.medan-tarikh :deep(> div > button[aria-expanded="true"] > span),
.medan-tarikh :deep(> div > button[aria-expanded="true"] > svg) {
    color: var(--aksen);
}

.medan-tarikh :deep(> div > button:focus-visible) {
    outline: 2px solid var(--aksen);
    outline-offset: 2px;
}

.medan-tarikh :deep(> div > div.absolute) {
    left: auto;
    right: 0;
}

.dark .medan-tarikh :deep(> div > button > span) {
    color: #A9A4C0;
}

/* ---------- Pratonton: pentas + helaian bertindan ---------- */
.kad-pratonton {
    padding: 8px;
}

.pentas {
    position: relative;
    isolation: isolate;
    display: grid;
    place-items: center;
    padding: 28px 20px 40px;
    border-radius: 22px;
    overflow: hidden;
    background:
        radial-gradient(120% 90% at 100% 0%, rgba(255, 255, 255, .7) 0%, rgba(255, 255, 255, 0) 55%),
        var(--pentas);
}

.dark .pentas {
    background: var(--pentas);
}

.pentas::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: -1;
    background-image: radial-gradient(rgba(28, 26, 34, .08) 1px, transparent 1px);
    background-size: 14px 14px;
    mask-image: linear-gradient(180deg, #000 0%, transparent 85%);
}

.dark .pentas::before {
    background-image: radial-gradient(rgba(255, 255, 255, .06) 1px, transparent 1px);
}

.helai-depan,
.helai-belakang {
    grid-area: 1 / 1;
    width: 100%;
    max-width: 290px;
    border-radius: 18px;
    transition: transform 420ms cubic-bezier(.2, 0, 0, 1);
}

.helai-depan {
    position: relative;
    z-index: 2;
    padding: 14px;
    background: #fff;
    box-shadow:
        0 0 0 1px rgba(28, 26, 34, .05),
        0 1px 2px rgba(28, 26, 34, .06),
        0 14px 28px -14px rgba(28, 26, 34, .28);
}

.helai-belakang {
    align-self: end;
    height: 120px;
    box-shadow: 0 0 0 1px rgba(28, 26, 34, .04);
}

.helai-1 {
    z-index: 1;
    background: var(--helai-1);
    transform: translateY(10px) scale(.94);
}

.helai-2 {
    z-index: 0;
    background: var(--helai-2);
    transform: translateY(19px) scale(.88);
}

.dark .helai-belakang {
    opacity: .35;
}

/* Hover atau borang lengkap: helaian terbentang seperti kad di tangan */
.kad-pratonton:hover .helai-depan,
.kad-pratonton.sedia .helai-depan {
    transform: translateY(-6px);
}

.kad-pratonton:hover .helai-1,
.kad-pratonton.sedia .helai-1 {
    transform: translate(-22px, 6px) rotate(-5deg) scale(.96);
}

.kad-pratonton:hover .helai-2,
.kad-pratonton.sedia .helai-2 {
    transform: translate(24px, 10px) rotate(6deg) scale(.92);
}

.blok-tarikh {
    width: 52px;
    flex-shrink: 0;
    text-align: center;
}

.syif {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 8px 6px 6px;
    border-radius: 10px;
    background: var(--aksen-lembut);
}

.syif-ganti {
    background: rgba(28, 26, 34, .04);
}

.syif-bar {
    width: 3px;
    height: 22px;
    flex-shrink: 0;
    border-radius: 999px;
    background: var(--aksen);
}

.syif-ganti .syif-bar {
    background: var(--helai-1);
}

.avatar-kecil {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 20px;
    height: 20px;
    border-radius: 999px;
    background: #fff;
    color: var(--warna);
    font-size: 8px;
    font-weight: 700;
    box-shadow: 0 0 0 1px color-mix(in srgb, var(--warna) 20%, transparent);
}

.slip {
    font-size: 11px;
}

.slip>div {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 6px 2px;
    border-top: 1px solid #F1EFF4;
}

.slip dt {
    flex-shrink: 0;
    color: #9A95A3;
}

.slip dd {
    font-weight: 500;
    color: #1C1A22;
    text-align: right;
}

/* Kemajuan */
.isi {
    padding: 18px 16px 14px;
}

.trek {
    height: 6px;
    border-radius: 999px;
    background: rgba(118, 118, 128, .14);
    overflow: hidden;
}

.trek-isi {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--aksen);
    transform-origin: left;
    transition: transform 500ms cubic-bezier(.2, 0, 0, 1);
}

.sedia .trek-isi {
    background: #1F7A4D;
}

.cip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #9A95A3;
    transition: color 200ms ease;
}

.cip.ok {
    color: #3A3546;
}

.dark .cip.ok {
    color: #C9C4DE;
}

.cip-titik {
    display: grid;
    place-items: center;
    width: 14px;
    height: 14px;
    border-radius: 999px;
    box-shadow: inset 0 0 0 1.5px rgba(118, 118, 128, .3);
    color: #fff;
    transition: background-color 300ms cubic-bezier(.2, 0, 0, 1), box-shadow 300ms ease;
}

.cip-titik svg {
    width: 8px;
    height: 8px;
    opacity: 0;
    transform: scale(.25);
    transition: opacity 300ms cubic-bezier(.2, 0, 0, 1), transform 300ms cubic-bezier(.2, 0, 0, 1);
}

.cip.ok .cip-titik {
    background: var(--aksen);
    box-shadow: none;
}

.cip.ok .cip-titik svg {
    opacity: 1;
    transform: none;
}

.pudar-enter-active,
.pudar-leave-active {
    transition: opacity 180ms cubic-bezier(.2, 0, 0, 1), transform 180ms cubic-bezier(.2, 0, 0, 1), filter 180ms ease;
}

.pudar-enter-from {
    opacity: 0;
    transform: translateY(6px);
    filter: blur(4px);
}

.pudar-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}


/* ---------- Lipatan senarai (grid 0fr -> 1fr, boleh disampuk) ---------- */
.lipat {
    display: grid;
    grid-template-rows: 0fr;
    opacity: 0;
    transition: grid-template-rows 380ms cubic-bezier(.2, 0, 0, 1), opacity 220ms ease;
}

.lipat.buka {
    grid-template-rows: 1fr;
    opacity: 1;
}

.lipat>div {
    min-height: 0;
    overflow: hidden;
}

.lipat .senarai {
    position: relative;
    border-radius: 0 0 20px 20px;
}

.lipat.buka>div {
    border-top: .5px solid rgba(60, 60, 67, .14);
}

.dark .lipat.buka>div {
    border-top-color: rgba(255, 255, 255, .12);
}

/* Baris pegawai dipilih */
.terpilih {
    min-height: 68px;
    padding-top: 10px;
    padding-bottom: 10px;
}

.avatar-isi {
    background: var(--aksen);
    color: #fff;
    box-shadow: 0 6px 14px -6px var(--aksen);
}

.dark .avatar-isi {
    color: #1A1826;
}

.butang-tukar {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 36px;
    padding: 0 14px;
    border-radius: 999px;
    background: var(--aksen-lembut);
    font-size: 13px;
    font-weight: 600;
    color: var(--aksen);
}

.butang-tukar:hover {
    background: color-mix(in srgb, var(--aksen) 16%, transparent);
}

.butang-tukar:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 2px;
}

.pilihan-enter-active {
    transition: opacity 300ms cubic-bezier(.2, 0, 0, 1), transform 300ms cubic-bezier(.2, 0, 0, 1), filter 300ms ease;
    transition-delay: 120ms;
}

.pilihan-leave-active {
    position: absolute;
    inset-inline: 0;
    transition: opacity 150ms ease-in, transform 150ms ease-in;
}

.pilihan-enter-from {
    opacity: 0;
    transform: translateY(8px) scale(.98);
    filter: blur(4px);
}

.pilihan-leave-to {
    opacity: 0;
    transform: translateY(-8px);
}

/* Butang ikon susun */
.butang-ikon {
    position: relative;
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    border-radius: 12px;
    background: #fff;
    color: #6B6675;
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .07);
}

.butang-ikon:hover:not(:disabled),
.butang-ikon.aktif {
    color: var(--aksen);
}

.butang-ikon:disabled {
    opacity: .4;
}

.butang-ikon:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 1px;
}

.titik-tapis {
    position: absolute;
    top: 7px;
    right: 7px;
    width: 7px;
    height: 7px;
    border-radius: 999px;
    background: var(--aksen);
    box-shadow: 0 0 0 2px #fff;
}

.dark .butang-ikon {
    background: rgba(255, 255, 255, .05);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08);
    color: #A9A4C0;
}

/* ---------- Jalur tarikh pantas ---------- */
.sel-tarikh {
    flex-direction: column;
    align-items: stretch;
    gap: 4px;
    padding-top: 4px;
    padding-bottom: 14px;
}

.jalur {
    display: flex;
    gap: 8px;
    margin: 0 -16px;
    padding: 4px 16px 4px;
    overflow-x: auto;
    scroll-snap-type: x proximity;
    scroll-padding-inline: 16px;
    scrollbar-width: none;
    mask-image: linear-gradient(90deg, transparent 0, #000 16px, #000 calc(100% - 24px), transparent 100%);
}

.jalur::-webkit-scrollbar {
    display: none;
}

.hari {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex-shrink: 0;
    min-width: 58px;
    padding: 8px 6px;
    border-radius: 16px;
    background: #fff;
    scroll-snap-align: start;
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .06);
    transition-property: transform, background-color, box-shadow, color;
}

.hari:hover:not(.pilih) {
    box-shadow: inset 0 0 0 1px var(--aksen-lembut), 0 6px 14px -10px rgba(28, 26, 34, .3);
}

.hari:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 2px;
}

.hari-nama {
    font-size: 10px;
    font-weight: 600;
    letter-spacing: .02em;
    color: var(--aksen);
    white-space: nowrap;
}

.hari-hb {
    margin-top: 1px;
    font-size: 20px;
    font-weight: 600;
    line-height: 1.1;
    letter-spacing: -0.03em;
    font-variant-numeric: tabular-nums;
    color: #1C1A22;
}

.hari-bulan {
    font-size: 10px;
    color: #9A95A3;
}

.hari.rehat .hari-nama {
    color: #9A95A3;
}

.hari.pilih {
    background: var(--aksen);
    box-shadow: 0 8px 18px -10px var(--aksen);
}

.hari.pilih .hari-nama,
.hari.pilih .hari-hb,
.hari.pilih .hari-bulan {
    color: #fff;
}

.hari-lain {
    background: var(--aksen-kuat);
}

.dark .hari {
    background: rgba(255, 255, 255, .05);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .06);
}

.dark .hari-hb {
    color: #EEEBFA;
}

.dark .hari.pilih .hari-nama,
.dark .hari.pilih .hari-hb,
.dark .hari.pilih .hari-bulan {
    color: #1A1826;
}

@media (prefers-reduced-motion: reduce) {

    .lipat,
    .pilihan-enter-active,
    .pilihan-leave-active {
        transition: none;
    }
}


/* ---------- Wizard ---------- */
.kad-langkah {
    padding-top: 8px;
}

.langkah-nav {
    position: relative;
    display: grid;
    grid-template-columns: 1fr 1fr;
    margin: 0 8px;
    padding: 4px;
    border-radius: 20px;
    background: #F4F2F7;
}

.penunjuk {
    position: absolute;
    top: 4px;
    bottom: 4px;
    left: 4px;
    width: calc(50% - 4px);
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 1px 2px rgba(28, 26, 34, .06), 0 6px 16px -8px rgba(28, 26, 34, .2);
    transition: transform 420ms cubic-bezier(.2, 0, 0, 1);
}

.langkah-btn {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
    min-height: 52px;
    padding: 8px 12px;
    border-radius: 16px;
    text-align: left;
    transition: transform 150ms ease-out;
}

.langkah-btn:active {
    transform: scale(.98);
}

.langkah-btn:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: -2px;
}

.langkah-btn .lencana {
    flex-shrink: 0;
    width: 26px;
    height: 26px;
}

.langkah-tajuk {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #6B6675;
    transition: color 200ms ease;
}

.langkah-ringkas {
    display: block;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 12px;
    color: #9A95A3;
}

.langkah-btn.aktif .langkah-tajuk {
    color: #1C1A22;
}

.dark .langkah-nav {
    background: rgba(255, 255, 255, .04);
}

.dark .penunjuk {
    background: rgba(255, 255, 255, .1);
    box-shadow: none;
}

.dark .langkah-btn.aktif .langkah-tajuk {
    color: #EEEBFA;
}

/* Pentas panel: potong mendatar sahaja, kalendar masih boleh keluar ke bawah */
.pentas-langkah {
    position: relative;
    overflow-x: clip;
}

.geser-kiri-enter-active,
.geser-kiri-leave-active,
.geser-kanan-enter-active,
.geser-kanan-leave-active {
    transition: transform 440ms cubic-bezier(.2, 0, 0, 1), opacity 320ms cubic-bezier(.2, 0, 0, 1), filter 320ms ease;
}

.geser-kiri-leave-active,
.geser-kanan-leave-active {
    position: absolute;
    inset: 0 0 auto 0;
    pointer-events: none;
}

.geser-kiri-enter-from {
    opacity: 0;
    transform: translateX(56px);
    filter: blur(4px);
}

.geser-kiri-leave-to {
    opacity: 0;
    transform: translateX(-56px);
    filter: blur(4px);
}

.geser-kanan-enter-from {
    opacity: 0;
    transform: translateX(-56px);
    filter: blur(4px);
}

.geser-kanan-leave-to {
    opacity: 0;
    transform: translateX(56px);
    filter: blur(4px);
}

.anak-panah-balik {
    transition: transform 220ms cubic-bezier(.2, 0, 0, 1);
}

.butang-batal:hover .anak-panah-balik {
    transform: translateX(-3px);
}

@media (prefers-reduced-motion: reduce) {

    .penunjuk,
    .langkah-btn {
        transition: none;
    }

    .geser-kiri-enter-active,
    .geser-kiri-leave-active,
    .geser-kanan-enter-active,
    .geser-kanan-leave-active {
        transition: opacity 150ms ease;
    }

    .geser-kiri-enter-from,
    .geser-kiri-leave-to,
    .geser-kanan-enter-from,
    .geser-kanan-leave-to {
        transform: none;
        filter: none;
    }
}



/* ---------- Senarai bahagian (akordion) ---------- */
.senarai-bahagian {
    position: relative;
}

.bhg {
    width: 100%;
    min-height: 52px;
    text-align: left;
    cursor: pointer;
    transition: background-color 200ms ease;
}

.bhg:not(:first-child)::before {
    content: '';
    position: absolute;
    top: 0;
    left: 16px;
    right: 0;
    height: 1px;
    background: rgba(60, 60, 67, .14);
    transform: scaleY(.5);
    transform-origin: top;
}

.bhg:hover {
    background: rgba(118, 118, 128, .05);
}

/* Sorotan serta-merta bila ditekan */
.bhg:active {
    background: rgba(118, 118, 128, .12);
    transition-duration: 0ms;
}

.bhg:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: -2px;
    border-radius: 14px;
}

.bhg-nama {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 15px;
    letter-spacing: -0.01em;
    color: #1C1A22;
    transition: color 200ms ease;
}

.bhg.terbuka .bhg-nama {
    font-weight: 600;
    color: var(--aksen);
}

.bhg-bil {
    flex-shrink: 0;
    font-size: 13px;
    font-variant-numeric: tabular-nums;
    color: #9A95A3;
}

.bhg-chevron {
    flex-shrink: 0;
    width: 16px;
    height: 16px;
    color: #B9B4C4;
    transition: transform 320ms cubic-bezier(.2, 0, 0, 1), color 200ms ease;
}

.bhg.terbuka .bhg-chevron {
    transform: rotate(90deg);
    color: var(--aksen);
}

.dark .bhg-nama {
    color: #EEEBFA;
}

.dark .bhg.terbuka .bhg-nama {
    color: var(--aksen);
}

.dark .bhg:not(:first-child)::before {
    background: rgba(255, 255, 255, .12);
}

/* Pegawai di bawah bahagian */
.bhg-pegawai {
    padding: 2px 0 6px;
}

.bhg-pegawai .baris,
.lipat [role="radiogroup"]>.baris {
    width: 100%;
    text-align: left;
}

.bhg-pegawai .baris {
    padding-left: 28px;
}

.bhg-pegawai .baris+.baris::before {
    left: 76px;
}

.baris:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: -2px;
    border-radius: 14px;
}

@media (prefers-reduced-motion: reduce) {
    .bhg-chevron {
        transition: none;
    }
}


/* ---------- Cip bahagian ---------- */
.cip-bhg-kotak {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding: 6px 16px 14px;
}

.cip-bhg {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 36px;
    padding: 0 15px 0 13px;
    border-radius: 999px;
    background: #fff;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: .01em;
    color: #3A3546;
    white-space: nowrap;
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .08);
    transition: transform 150ms ease-out, background-color 220ms cubic-bezier(.2, 0, 0, 1), color 220ms ease, box-shadow 220ms ease;
}

.cip-bhg:hover:not(.aktif) {
    color: var(--aksen);
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--aksen) 35%, transparent);
}

.cip-bhg:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 2px;
}

.cip-bhg-titik {
    width: 7px;
    height: 7px;
    flex-shrink: 0;
    border-radius: 999px;
    background: #C9C4D3;
    transition: background-color 220ms ease;
}

.cip-bhg.ada .cip-bhg-titik {
    background: #1F7A4D;
}

.cip-bhg.aktif {
    background: var(--aksen);
    color: #fff;
    box-shadow: 0 6px 16px -8px var(--aksen);
}

.cip-bhg.aktif .cip-bhg-titik {
    background: rgba(255, 255, 255, .75);
}

.cip-bhg.aktif.ada .cip-bhg-titik {
    background: #6EE7A8;
}

.dark .cip-bhg {
    background: rgba(255, 255, 255, .05);
    color: #C9C4DE;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08);
}

.dark .cip-bhg.aktif {
    background: var(--aksen);
    color: #1A1826;
}

/* Kepala senarai nama */
.bhg-kepala {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 16px 6px;
    border-top: .5px solid rgba(60, 60, 67, .14);
    font-size: 12px;
    font-weight: 500;
    color: #6B6675;
}

.dark .bhg-kepala {
    border-top-color: rgba(255, 255, 255, .12);
    color: #8F8AA8;
}

.bhg-pegawai .baris {
    padding-left: 16px;
}

.bhg-pegawai .baris+.baris::before {
    left: 64px;
}

/* Tukar bahagian: senarai lama pudar keluar, baru masuk berperingkat */
.tukar-bhg-enter-active {
    transition: opacity 200ms cubic-bezier(.2, 0, 0, 1);
}

.tukar-bhg-leave-active {
    transition: opacity 120ms ease-in;
}

.tukar-bhg-enter-from,
.tukar-bhg-leave-to {
    opacity: 0;
}

.masuk-baris {
    animation: masukBaris 300ms cubic-bezier(.2, 0, 0, 1) both;
    animation-delay: calc(var(--k) * 24ms);
}

@keyframes masukBaris {
    from {
        opacity: 0;
        transform: translateY(8px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    .masuk-baris {
        animation: none;
    }

    .cip-bhg:active {
        transform: none;
    }
}


/* ---------- Cip pegawai (sebaris, berbalut) ---------- */
.cip-pegawai-kotak {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding: 4px 16px 16px;
}

.cip-pegawai {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    max-width: 100%;
    min-height: 40px;
    padding: 0 14px 0 4px;
    border-radius: 999px;
    background: #fff;
    font-size: 13px;
    color: #1C1A22;
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .08);
    transition: transform 150ms ease-out, background-color 220ms cubic-bezier(.2, 0, 0, 1), color 220ms ease, box-shadow 220ms ease;
}

.cip-pegawai:hover:not(.dipilih) {
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--aksen) 35%, transparent), 0 6px 14px -10px rgba(28, 26, 34, .35);
}

.cip-pegawai:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 2px;
}

.cip-nama {
    min-width: 0;
    max-width: 240px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-weight: 600;
    letter-spacing: -0.005em;
}

.cip-gred {
    flex-shrink: 0;
    font-size: 11px;
    font-variant-numeric: tabular-nums;
    color: #9A95A3;
}

.avatar-cip {
    width: 32px !important;
    height: 32px !important;
    font-size: 11px !important;
}

.avatar-cip .avatar-semak {
    width: 14px;
    height: 14px;
}

.cip-pegawai.dipilih {
    background: var(--aksen);
    color: #fff;
    box-shadow: 0 8px 18px -10px var(--aksen);
}

.cip-pegawai.dipilih .cip-gred {
    color: rgba(255, 255, 255, .75);
}

.cip-pegawai.dipilih .avatar {
    background: #fff;
    color: var(--aksen);
}

.dark .cip-pegawai {
    background: rgba(255, 255, 255, .05);
    color: #EEEBFA;
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08);
}

.dark .cip-pegawai.dipilih {
    background: var(--aksen);
    color: #1A1826;
}

.dark .cip-pegawai.dipilih .cip-gred {
    color: rgba(26, 24, 38, .7);
}


/* ---------- Cip pegawai padat (sama gaya cip bahagian) ---------- */
.cip-pegawai {
    min-height: 36px;
    padding: 0 14px 0 12px;
    gap: 7px;
    font-size: 13px;
    letter-spacing: .01em;
}

.cip-nama {
    max-width: 200px;
    text-transform: uppercase;
}

.cip-tanda {
    position: relative;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 7px;
    height: 7px;
    border-radius: 999px;
    background: #C9C4D3;
    color: var(--aksen);
    transition: width 300ms cubic-bezier(.2, 0, 0, 1), height 300ms cubic-bezier(.2, 0, 0, 1), background-color 220ms ease;
}

.cip-tanda svg {
    width: 10px;
    height: 10px;
    opacity: 0;
    transform: scale(.25);
    filter: blur(4px);
    transition: opacity 300ms cubic-bezier(.2, 0, 0, 1), transform 300ms cubic-bezier(.2, 0, 0, 1), filter 300ms ease;
}

/* Bila dipilih: titik membesar jadi bulatan putih bertanda semak */
.cip-pegawai.dipilih .cip-tanda {
    width: 16px;
    height: 16px;
    background: #fff;
}

.cip-pegawai.dipilih .cip-tanda svg {
    opacity: 1;
    transform: none;
    filter: none;
}

.dark .cip-pegawai.dipilih .cip-tanda {
    background: #1A1826;
}

@media (prefers-reduced-motion: reduce) {

    .cip-tanda,
    .cip-tanda svg {
        transition: none;
        transform: none;
        filter: none;
    }
}


/* ---------- Intai pratonton ---------- */
.helai-depan.intai {
    box-shadow:
        0 0 0 1.5px color-mix(in srgb, var(--aksen) 55%, transparent),
        0 1px 2px rgba(28, 26, 34, .06),
        0 18px 32px -14px rgba(28, 26, 34, .32);
}

.lencana-intai {
    position: absolute;
    top: -9px;
    right: 12px;
    padding: 2px 8px;
    border-radius: 999px;
    background: var(--aksen);
    font-size: 10px;
    font-weight: 600;
    color: #fff;
}

.dark .lencana-intai {
    color: #1A1826;
}


/* ---------- Penunjuk langkah (stepper) ---------- */
.stepper {
    position: relative;
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 16px;
    padding-top: 8px;
}

.stepper::after {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 1px;
    background: rgba(60, 60, 67, .14);
    transform: scaleY(.5);
    transform-origin: bottom;
}

.step {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    padding: 10px 12px 16px;
    border-radius: 14px 14px 0 0;
    text-align: left;
    transition: background-color 200ms ease, transform 150ms ease-out;
}

.step:hover {
    background: rgba(118, 118, 128, .06);
}

.step:active {
    transform: scale(.98);
}

.step:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: -2px;
}

.step-bulat {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 30px;
    height: 30px;
    border-radius: 999px;
    color: #9A95A3;
    font-size: 13px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    box-shadow: inset 0 0 0 1.5px #D9D5E0;
    transition: background-color 300ms cubic-bezier(.2, 0, 0, 1), color 300ms ease, box-shadow 300ms ease;
}

.step.aktif .step-bulat {
    background: var(--aksen);
    color: #fff;
    box-shadow: 0 6px 14px -8px var(--aksen);
}

.step.siap:not(.aktif) .step-bulat {
    background: var(--aksen-lembut);
    color: var(--aksen);
    box-shadow: none;
}

.step-no,
.step-semak {
    grid-area: 1 / 1;
    transition: opacity 300ms cubic-bezier(.2, 0, 0, 1), transform 300ms cubic-bezier(.2, 0, 0, 1), filter 300ms ease;
}

.step-semak {
    width: 14px;
    height: 14px;
    opacity: 0;
    transform: scale(.25);
    filter: blur(4px);
}

.step.siap .step-no {
    opacity: 0;
    transform: scale(.25);
    filter: blur(4px);
}

.step.siap .step-semak {
    opacity: 1;
    transform: none;
    filter: none;
}

.step-tajuk {
    display: block;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: -0.01em;
    color: #6B6675;
    transition: color 200ms ease;
}

.step.aktif .step-tajuk {
    color: #1C1A22;
}

.step-ringkas {
    display: block;
    max-width: 220px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 12px;
    color: #9A95A3;
}

.step.siap .step-ringkas {
    color: #6B6675;
}

/* Garis bawah: yang lama mengecut ke arah yang baru, yang baru tumbuh dari arah yang lama */
.step-garis-bawah {
    position: absolute;
    left: 12px;
    right: 12px;
    bottom: 0;
    height: 2.5px;
    border-radius: 2px 2px 0 0;
    background: var(--aksen);
    transform: scaleX(0);
    transition: transform 420ms cubic-bezier(.2, 0, 0, 1);
}

.step-A .step-garis-bawah {
    transform-origin: right;
}

.step-B .step-garis-bawah {
    transform-origin: left;
}

.step.aktif .step-garis-bawah {
    transform: scaleX(1);
}

/* Garis penyambung yang terisi ikut kemajuan */
.stepper-garis {
    flex: 1;
    min-width: 24px;
    height: 2px;
    margin-bottom: 6px;
    border-radius: 2px;
    background: rgba(118, 118, 128, .18);
    overflow: hidden;
}

.stepper-garis-isi {
    display: block;
    height: 100%;
    border-radius: inherit;
    background: var(--aksen);
    transform-origin: left;
    transition: transform 500ms cubic-bezier(.2, 0, 0, 1);
}

.dark .stepper::after {
    background: rgba(255, 255, 255, .12);
}

.dark .step:hover {
    background: rgba(255, 255, 255, .04);
}

.dark .step-bulat {
    box-shadow: inset 0 0 0 1.5px rgba(255, 255, 255, .18);
}

.dark .step.aktif .step-bulat {
    color: #1A1826;
}

.dark .step.aktif .step-tajuk {
    color: #EEEBFA;
}

.dark .stepper-garis {
    background: rgba(255, 255, 255, .1);
}

@media (max-width: 640px) {
    .step-ringkas {
        max-width: 110px;
    }

    .step {
        gap: 8px;
        padding-inline: 6px;
    }
}

@media (prefers-reduced-motion: reduce) {

    .step,
    .step-garis-bawah,
    .stepper-garis-isi {
        transition: none;
    }

    .step:active {
        transform: none;
    }

    .step-no,
    .step-semak {
        transform: none !important;
        filter: none !important;
        transition: opacity 150ms ease;
    }
}


/* ---------- Segmen langkah berilustrasi ---------- */
.segmen-langkah {
    position: relative;
    display: grid;
    grid-template-columns: 1fr 1fr;
    margin: 0 8px;
    padding: 5px;
    border-radius: 24px;
    background: rgba(118, 118, 128, .08);
}

.sl-thumb {
    position: absolute;
    top: 5px;
    bottom: 5px;
    left: 5px;
    width: calc(50% - 5px);
    border-radius: 20px;
    background: #fff;
    box-shadow:
        inset 0 0 0 1px rgba(28, 26, 34, .05),
        0 1px 2px rgba(28, 26, 34, .06),
        0 14px 28px -16px rgba(28, 26, 34, .32);
    transition: transform 460ms cubic-bezier(.2, 0, 0, 1);
}

.sl-item {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
    padding: 8px 14px 8px 8px;
    border-radius: 20px;
    text-align: left;
    transition: transform 150ms ease-out, background-color 200ms ease;
}

.sl-item:not(.aktif):hover {
    background: rgba(255, 255, 255, .55);
}

.sl-item:active {
    transform: scale(.98);
}

.sl-item:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: -2px;
}

/* Pentas mini: latar bertitik, helaian bertindan */
.sl-pentas {
    position: relative;
    isolation: isolate;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 76px;
    height: 58px;
    border-radius: 14px;
    background: rgba(118, 118, 128, .1);
    transition: background-color 360ms cubic-bezier(.2, 0, 0, 1);
}

.sl-pentas::before {
    content: '';
    position: absolute;
    inset: 0;
    z-index: -1;
    border-radius: inherit;
    background-image: radial-gradient(rgba(28, 26, 34, .09) 1px, transparent 1px);
    background-size: 8px 8px;
    mask-image: linear-gradient(180deg, #000 0%, transparent 90%);
}

.sl-item.aktif .sl-pentas {
    background: var(--pentas);
}

.sl-depan,
.sl-helai-belakang {
    grid-area: 1 / 1;
    border-radius: 8px;
    transition: transform 380ms cubic-bezier(.2, 0, 0, 1), opacity 300ms ease;
}

.sl-depan {
    position: relative;
    z-index: 2;
    padding: 5px 7px;
    background: #fff;
    box-shadow: 0 0 0 1px rgba(28, 26, 34, .05), 0 6px 12px -8px rgba(28, 26, 34, .4);
}

.sl-helai-belakang {
    z-index: 1;
    width: 46px;
    height: 32px;
    background: var(--helai-1);
    opacity: 0;
    transform: translateY(5px) scale(.9);
}

.sl-item.aktif .sl-helai-belakang {
    opacity: .85;
}

/* Hover / aktif: helaian terbentang sedikit seperti kad pilihan */
.sl-item:hover .sl-depan,
.sl-item.aktif .sl-depan {
    transform: translateY(-2px) rotate(-2deg);
}

.sl-item:hover .sl-helai-belakang,
.sl-item.aktif .sl-helai-belakang {
    opacity: .85;
    transform: translate(7px, 5px) rotate(7deg) scale(.92);
}

.sl-pil {
    display: flex;
    align-items: center;
    gap: 3px;
    height: 8px;
    transition: transform 300ms cubic-bezier(.2, 0, 0, 1);
    transition-delay: calc(var(--n) * 40ms);
}

.sl-item:hover .sl-pil {
    transform: translateX(1.5px);
}

.sl-pil-titik {
    width: 4px;
    height: 4px;
    border-radius: 999px;
    background: #C9C4D3;
    transition: background-color 300ms ease;
}

.sl-pil-bar {
    height: 3px;
    border-radius: 2px;
    background: rgba(28, 26, 34, .3);
    transition: background-color 300ms ease;
}

.sl-pil.isi .sl-pil-titik,
.sl-pil.isi .sl-pil-bar {
    background: var(--aksen);
}

.sl-tarikh {
    min-width: 34px;
    padding: 4px 8px;
    text-align: center;
}

.sl-hari {
    display: block;
    font-size: 7px;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--aksen);
}

.sl-hb {
    display: block;
    font-size: 17px;
    font-weight: 600;
    line-height: 1;
    letter-spacing: -0.04em;
    font-variant-numeric: tabular-nums;
    color: #1C1A22;
}

/* Lencana siap: muncul dengan silang-pudar */
.sl-semak {
    position: absolute;
    top: -5px;
    right: -5px;
    z-index: 3;
    display: grid;
    place-items: center;
    width: 18px;
    height: 18px;
    border-radius: 999px;
    background: var(--aksen);
    color: #fff;
    box-shadow: 0 0 0 2px #fff;
    opacity: 0;
    transform: scale(.25);
    filter: blur(4px);
    transition: opacity 300ms cubic-bezier(.2, 0, 0, 1), transform 300ms cubic-bezier(.2, 0, 0, 1), filter 300ms ease;
}

.sl-semak svg {
    width: 10px;
    height: 10px;
}

.sl-item.siap .sl-semak {
    opacity: 1;
    transform: none;
    filter: none;
}

/* Teks */
.sl-label {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 500;
    color: #9A95A3;
    transition: color 200ms ease;
}

.sl-titik {
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: #C9C4D3;
    transition: background-color 200ms ease;
}

.sl-item.aktif .sl-label {
    color: var(--aksen);
}

.sl-item.aktif .sl-titik {
    background: var(--aksen);
}

.sl-tajuk {
    display: block;
    margin-top: 2px;
    font-size: 15px;
    font-weight: 600;
    line-height: 1.25;
    letter-spacing: -0.015em;
    color: #6B6675;
    transition: color 200ms ease;
}

.sl-item.aktif .sl-tajuk {
    color: #1C1A22;
}

.sl-ringkas {
    display: block;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 12px;
    color: #9A95A3;
}

.sl-panah {
    flex-shrink: 0;
    width: 16px;
    height: 16px;
    color: var(--aksen);
    opacity: 0;
    transform: translateX(-4px);
    transition: opacity 220ms ease, transform 220ms cubic-bezier(.2, 0, 0, 1);
}

.sl-item:not(.aktif):hover .sl-panah {
    opacity: 1;
    transform: none;
}

/* Mod gelap */
.dark .segmen-langkah {
    background: rgba(255, 255, 255, .04);
}

.dark .sl-thumb {
    background: rgba(255, 255, 255, .09);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08);
}

.dark .sl-item:not(.aktif):hover {
    background: rgba(255, 255, 255, .03);
}

.dark .sl-pentas::before {
    background-image: radial-gradient(rgba(255, 255, 255, .07) 1px, transparent 1px);
}

.dark .sl-item.aktif .sl-tajuk {
    color: #EEEBFA;
}

.dark .sl-semak {
    box-shadow: 0 0 0 2px #1A1826;
    color: #1A1826;
}

@media (max-width: 640px) {
    .sl-pentas {
        width: 52px;
        height: 46px;
    }

    .sl-ringkas,
    .sl-panah {
        display: none;
    }

    .sl-item {
        gap: 10px;
        padding-right: 8px;
    }
}

@media (prefers-reduced-motion: reduce) {

    .sl-thumb,
    .sl-item,
    .sl-depan,
    .sl-helai-belakang,
    .sl-pil,
    .sl-panah {
        transition: none;
    }

    .sl-item:active,
    .sl-item:hover .sl-depan,
    .sl-item.aktif .sl-depan,
    .sl-item:hover .sl-pil {
        transform: none;
    }

    .sl-semak {
        transform: none;
        filter: none;
        transition: opacity 150ms ease;
    }
}


/* ---------- Tab Harian/Mingguan: setiap tab bawa warna jadualnya ---------- */
.tab-harian {
    --warna-tab: #7A3FD1;
    --warna-tab-lembut: rgba(122, 63, 209, .1);
}

.tab-mingguan {
    --warna-tab: #EA580C;
    --warna-tab-lembut: rgba(234, 88, 12, .1);
}

:global(.dark) .tab-harian {
    --warna-tab: #B48CFF;
    --warna-tab-lembut: rgba(180, 140, 255, .14);
}

:global(.dark) .tab-mingguan {
    --warna-tab: #FB923C;
    --warna-tab-lembut: rgba(251, 146, 60, .14);
}

.segmen-item {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    transition-property: transform, background-color, color, box-shadow;
    transition-duration: 200ms;
}

.tab-titik {
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: #C9C4D3;
    transition: background-color 200ms ease, transform 300ms cubic-bezier(.2, 0, 0, 1);
}

.segmen-item.aktif .tab-titik {
    background: var(--warna-tab);
}

.segmen-item.aktif {
    color: var(--warna-tab);
}

.segmen-item:focus-visible {
    outline-color: var(--warna-tab);
}

/* ---------- Baris pil (aras, pegawai ganti) ---------- */
.sel-pil {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
    padding-top: 12px;
    padding-bottom: 14px;
}

.cip-baris {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.input-tersembunyi {
    position: absolute;
    left: 16px;
    bottom: 0;
    width: 1px;
    height: 1px;
    opacity: 0;
    pointer-events: none;
}

.hari-minggu {
    min-width: 78px;
}

.hari-minggu .hari-hb {
    font-size: 17px;
}

.nota-minggu {
    display: flex;
    align-items: center;
    gap: 8px;
    padding-top: 6px;
    font-size: 13px;
    color: #6B6675;
}

.dark .nota-minggu {
    color: #A9A4C0;
}

@media (prefers-reduced-motion: reduce) {
    .tab-titik {
        transition: none;
    }

    .segmen-item:hover:not(.aktif) .tab-titik {
        transform: none;
    }
}


/* ---------- Segmen langkah: hover ikut warna jadual ---------- */
.sl-item:not(.aktif):hover .sl-pentas {
    background: color-mix(in srgb, var(--pentas) 75%, transparent);
}

.sl-item:hover .sl-label {
    color: var(--aksen);
}

.sl-item:hover .sl-titik {
    background: var(--aksen);
}

.sl-item:not(.aktif):hover .sl-tajuk {
    color: #1C1A22;
}

.dark .sl-item:not(.aktif):hover .sl-tajuk {
    color: #EEEBFA;
}

/* Pil pegawai terpilih: bayang hover menunjukkan boleh ditekan semula untuk nyahpilih */
.cip-pegawai.dipilih:hover {
    background: color-mix(in srgb, var(--aksen) 88%, #000);
}


/* Tab Harian/Mingguan terpilih: butang penuh berwarna, tulisan putih */
.tab-harian {
    --warna-tab-isi: #7A3FD1;
}

.tab-mingguan {
    --warna-tab-isi: #EA580C;
}

.segmen-item.aktif {
    background: var(--warna-tab-isi);
    color: #fff;
    box-shadow: 0 6px 14px -8px var(--warna-tab-isi);
}

.segmen-item.aktif .tab-titik {
    background: rgba(255, 255, 255, .85);
}

.dark .segmen-item.aktif {
    background: var(--warna-tab-isi);
    color: #fff;
}


/* Segmen langkah aktif: latar lembut selari kad pilihan (harian ungu pudar, mingguan oren pudar) */
.sl-thumb {
    background:
        radial-gradient(120% 90% at 100% 0%, rgba(255, 255, 255, .7) 0%, rgba(255, 255, 255, 0) 55%),
        var(--pentas);
    box-shadow:
        inset 0 0 0 1px rgba(28, 26, 34, .05),
        0 1px 2px rgba(28, 26, 34, .05),
        0 12px 26px -18px rgba(28, 26, 34, .35);
}

.dark .sl-thumb {
    background: var(--pentas);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08);
}

.sl-item.aktif .sl-label {
    color: var(--aksen);
}

.sl-item.aktif .sl-titik {
    background: var(--aksen);
}

.sl-item.aktif .sl-tajuk {
    color: #1C1A22;
}

.dark .sl-item.aktif .sl-tajuk {
    color: #EEEBFA;
}

.sl-item.aktif .sl-ringkas {
    color: #6B6675;
}

.sl-item.aktif .sl-pentas {
    background: rgba(255, 255, 255, .55);
}

.sl-item.aktif .sl-helai-belakang {
    background: var(--helai-1);
}


/* ---------- Pratonton jadual penuh ---------- */
.pentas-jadual {
    padding: 18px 14px 26px;
}

.helai-jadual {
    max-width: none;
    padding: 14px 14px 12px;
}

.nav-bulan {
    display: grid;
    place-items: center;
    width: 30px;
    height: 30px;
    border-radius: 999px;
    color: #6B6675;
}

.nav-bulan:hover {
    background: var(--aksen-lembut);
    color: var(--aksen);
}

.nav-bulan:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 1px;
}

.kal-kepala,
.kal-minggu {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 4px;
}

.kal-kepala span {
    padding-bottom: 4px;
    text-align: center;
    font-size: 9px;
    font-weight: 600;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: #9A95A3;
}

.kal {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.kal-minggu {
    position: relative;
    border-radius: 10px;
    transition: background-color 200ms ease;
}

.kal-minggu.boleh-tekan {
    cursor: pointer;
    padding: 3px;
}

.kal-minggu.boleh-tekan:hover {
    background: var(--aksen-lembut);
}

.kal-minggu.minggu-draf {
    background: var(--aksen-lembut);
    box-shadow: inset 0 0 0 1.5px var(--aksen);
}

.kal-hari {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    min-width: 0;
    min-height: 44px;
    padding: 4px 5px;
    border-radius: 8px;
    background: rgba(118, 118, 128, .06);
    text-align: left;
    transition: transform 150ms ease-out, background-color 220ms cubic-bezier(.2, 0, 0, 1), box-shadow 220ms ease;
    animation: kalMasuk 320ms cubic-bezier(.2, 0, 0, 1) both;
    animation-delay: calc(var(--k) * 10ms);
}

@keyframes kalMasuk {
    from {
        opacity: 0;
        transform: translateY(4px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

.boleh-tekan .kal-hari {
    min-height: 26px;
    background: transparent;
}

.kal-hari:hover {
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--aksen) 40%, transparent);
}

.kal-hari:active {
    transform: scale(.96);
}

.kal-hari:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 1px;
}

.kal-hari.luar {
    opacity: .4;
}

.kal-hari.ada {
    background: var(--aksen-lembut);
}

.kal-hari.kini .kal-hb {
    color: var(--aksen);
    font-weight: 700;
}

.kal-hari.draf {
    background: var(--aksen);
    box-shadow: 0 6px 14px -8px var(--aksen);
}

.kal-hari.draf .kal-hb,
.kal-hari.draf .kal-nama,
.kal-hari.draf .kal-lagi {
    color: #fff;
}

.kal-hb {
    font-size: 11px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: #1C1A22;
}

.kal-nama {
    display: block;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 8.5px;
    font-weight: 600;
    text-transform: uppercase;
    color: var(--aksen);
}

.kal-lagi {
    position: absolute;
    top: 4px;
    right: 5px;
    font-size: 8px;
    font-weight: 600;
    color: #9A95A3;
}

/* Mingguan: jalur pegawai merentasi minggu */
.kal-jalur {
    grid-column: 1 / -1;
    display: flex;
    flex-direction: column;
    gap: 3px;
    padding: 0 2px 3px;
}

.jalur-pegawai {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    min-height: 22px;
    padding: 0 8px;
    border-radius: 6px;
    background: var(--aksen-lembut);
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
    color: var(--aksen);
}

.jalur-pegawai.draf {
    background: var(--aksen);
    color: #fff;
}

.jalur-bhg {
    flex-shrink: 0;
    font-size: 9px;
    font-weight: 500;
    opacity: .75;
}

.jalur-kosong {
    padding: 2px 8px;
    font-size: 10px;
    color: #B9B4C4;
}

/* Butiran */
.kal-butiran {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid #F1EFF4;
    min-height: 74px;
}

.butiran-baris {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 8px 6px 6px;
    border-radius: 10px;
    background: rgba(28, 26, 34, .035);
}

.butiran-baris.draf {
    background: var(--aksen-lembut);
}

.butiran-bar {
    width: 3px;
    height: 24px;
    flex-shrink: 0;
    border-radius: 999px;
    background: var(--helai-1);
}

.butiran-baris.draf .butiran-bar {
    background: var(--aksen);
}

.lencana-baru {
    flex-shrink: 0;
    padding: 1px 7px;
    border-radius: 999px;
    background: var(--aksen);
    font-size: 9px;
    font-weight: 600;
    color: #fff;
}

@media (prefers-reduced-motion: reduce) {
    .kal-hari {
        animation: none;
    }

    .kal-hari:active {
        transform: none;
    }
}


/* ---------- Pratonton Lampiran rasmi ---------- */
.kad-lampiran {
    padding: 8px;
}

.lampiran-kepala {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    padding: 16px 16px 14px;
}

.pentas-lampiran {
    display: block;
    padding: 28px 20px 32px;
}

.kertas {
    max-width: 794px;
    margin: 0 auto;
    padding: 44px 52px 40px;
    border-radius: 6px;
    background: #fff;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 12.5px;
    color: #000;
    box-shadow:
        0 0 0 1px rgba(28, 26, 34, .05),
        0 1px 2px rgba(28, 26, 34, .06),
        0 18px 36px -18px rgba(28, 26, 34, .32);
}

.k-ruj {
    text-align: right;
    font-style: italic;
    font-size: 11px;
}

.k-lampiran {
    margin-top: 10px;
    text-align: right;
    font-weight: 700;
    text-decoration: underline;
}

.k-tajuk {
    margin: 18px 0 20px;
    text-align: center;
    font-weight: 700;
    line-height: 1.35;
}

.k-medan {
    width: 100%;
    margin-bottom: 18px;
    border-collapse: collapse;
}

.k-medan td {
    padding: 2px 0;
    vertical-align: bottom;
}

.k-label {
    width: 110px;
    font-weight: 700;
}

.k-titik {
    width: 16px;
}

.k-isi {
    border-bottom: 1px solid #000;
}

.k-kotak {
    width: 100%;
    margin-bottom: 16px;
    border-collapse: collapse;
}

.k-kotak td {
    padding: 4px 6px;
    border: 1px solid #000;
    font-weight: 700;
}

.k-jadual {
    width: 100%;
    border-collapse: collapse;
}

.k-jadual th,
.k-jadual td {
    padding: 3px 6px;
    border: 1px solid #000;
    vertical-align: middle;
}

.k-jadual th {
    background: #dbe5f1;
    text-align: center;
    font-weight: 700;
}

.k-sub {
    font-size: 11px;
}

.k-tarikh {
    white-space: nowrap;
}

.k-minggu {
    font-weight: 700;
}

.k-b td {
    padding-top: 10px;
    padding-bottom: 10px;
}

.k-jawatan {
    font-size: 11px;
}

.k-ganti {
    font-size: 10.5px;
    font-style: italic;
}

.k-pegawai+.k-pegawai {
    margin-top: 3px;
}

.k-jadual tbody tr {
    transition: background-color 220ms ease;
}

.k-jadual tbody tr.k-pilih {
    cursor: pointer;
}

.k-jadual tbody tr.k-pilih:hover {
    background: rgba(118, 118, 128, .06);
}

.k-jadual tbody tr.k-draf,
.k-jadual tbody tr.k-draf:hover {
    background: var(--aksen-lembut);
}

.k-draf .k-pegawai:first-child {
    font-weight: 700;
    animation: drafMasuk 360ms cubic-bezier(.2, 0, 0, 1) both;
}

@keyframes drafMasuk {
    from {
        opacity: 0;
        transform: translateY(4px);
    }

    to {
        opacity: 1;
        transform: none;
    }
}

.k-disediakan {
    margin-top: 20px;
}

@media (max-width: 640px) {
    .kertas {
        padding: 24px 16px;
        font-size: 11px;
    }

    .k-tarikh {
        white-space: normal;
    }
}

@media (prefers-reduced-motion: reduce) {
    .k-draf .k-pegawai:first-child {
        animation: none;
    }
}


/* Lampiran di sebelah pratonton: kertas menyesuaikan lebar lajur */
.kad-lampiran {
    container-type: inline-size;
}




/* Kertas lampiran diskala supaya muat tinggi skrin */
.pentas.pentas-lampiran {
    display: block;
}

.kertas-bingkai {
    position: relative;
    width: 100%;
}

.kertas-bingkai .kertas {
    transform-origin: top center;
}

.kertas-bingkai .kertas[style*="scale"] {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
}


/* Slip dalam lajur sempit: benarkan mengecil, teks panjang dibalut / dipendekkan */
.kad-pratonton .pentas {
    grid-template-columns: minmax(0, 1fr);
    padding-inline: 14px;
}

.kad-pratonton .helai-depan,
.kad-pratonton .helai-belakang {
    min-width: 0;
    max-width: 100%;
}

.kad-pratonton .helai-depan {
    padding: 12px;
}

.kad-pratonton .slip>div {
    min-width: 0;
}

.kad-pratonton .slip dd {
    min-width: 0;
    overflow-wrap: anywhere;
}

.kad-pratonton .slip dd.truncate {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}


/* Butang saiz penuh (ikon) & buka paparan penuh (butang berwarna) */
.butang-ikon-saiz {
    position: relative;
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: #fff;
    color: #6B6675;
    box-shadow: inset 0 0 0 1px rgba(28, 26, 34, .08);
}

.butang-ikon-saiz:hover {
    color: var(--aksen);
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--aksen) 40%, transparent);
}

.butang-ikon-saiz[aria-pressed="true"] {
    background: var(--aksen-lembut);
    color: var(--aksen);
}

.butang-ikon-saiz:focus-visible,
.butang-buka:focus-visible {
    outline: 2px solid var(--aksen);
    outline-offset: 2px;
}

.ikon-saiz {
    grid-area: 1 / 1;
    width: 20px;
    height: 20px;
    opacity: 0;
    transform: scale(.25);
    filter: blur(4px);
    transition: opacity 300ms cubic-bezier(.2, 0, 0, 1), transform 300ms cubic-bezier(.2, 0, 0, 1), filter 300ms ease;
}

.ikon-saiz.tampak {
    opacity: 1;
    transform: none;
    filter: none;
}

.butang-buka {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 40px;
    padding: 0 16px;
    border-radius: 12px;
    background: var(--isi-langkah, var(--aksen));
    font-size: 14px;
    font-weight: 600;
    color: #fff;
    box-shadow: 0 6px 14px -8px var(--isi-langkah, var(--aksen));
}

.butang-buka:hover {
    background: color-mix(in srgb, var(--isi-langkah, var(--aksen)) 88%, #000);
}

.butang-buka:hover .anak-panah {
    transform: translate(2px, -2px);
}

.dark .butang-ikon-saiz {
    background: rgba(255, 255, 255, .05);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .08);
    color: #A9A4C0;
}

@media (prefers-reduced-motion: reduce) {
    .ikon-saiz {
        transform: none;
        filter: none;
        transition: opacity 150ms ease;
    }
}


/* ---------- Kemas layout tiga lajur ---------- */
/* Segmen langkah: tajuk tidak pecah baris; pentas mini disembunyi bila lajur sempit */
.kad-langkah {
    container-type: inline-size;
}

.sl-label,
.sl-tajuk {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sl-item>.min-w-0 {
    min-width: 0;
}

@container (max-width: 560px) {

    .sl-pentas,
    .sl-panah {
        display: none;
    }

    .sl-item {
        padding: 10px 14px;
    }
}

.kosong-rapat {
    padding: 16px 16px 20px;
}

/* Kepala lampiran: maklumat di atas, kawalan sebaris di bawah */
.lampiran-kepala {
    flex-direction: column;
    align-items: stretch;
    gap: 12px;
    padding: 16px 16px 12px;
}

.lampiran-kepala>div:last-child {
    justify-content: space-between;
}

.lampiran-kepala .butang-buka {
    margin-left: auto;
}

.lampiran-kepala .tajuk {
    margin-top: 4px;
    font-size: 18px;
}

.lampiran-kepala .huraian {
    margin-top: 2px;
}

.pentas-lampiran {
    padding: 18px 14px 20px;
}


/* Kertas A4 sebenar (794 x 1123px) yang diskala keseluruhan, tidak berbalut ikut lajur */
.kertas-bingkai .kertas,
.kertas-bingkai .kertas[style*="scale"] {
    position: absolute;
    top: 0;
    left: 50%;
    right: auto;
    width: 794px;
    max-width: none;
    min-height: 1123px;
    margin: 0;
    padding: 56px 64px 48px;
    transform-origin: top center;
}

/* ---------- Bucu squircle (bila disokong) ---------- */
@supports (corner-shape: squircle) {
    .kad {
        border-radius: 56px;
        corner-shape: squircle;
    }

    .pentas,
    .baris-baris {
        border-radius: 44px;
        corner-shape: squircle;
    }

    .helai-depan,
    .helai-belakang {
        border-radius: 28px;
        corner-shape: squircle;
    }
}

/* ---------- Kebolehcapaian ---------- */
@media (prefers-reduced-motion: reduce) {

    .masuk,
    .kata {
        animation: none;
    }

    .tekan:active:not(:disabled),
    .baris:active .avatar {
        transform: none;
    }

    .helai-depan,
    .helai-belakang,
    .trek-isi,
    .anak-panah,
    .suis,
    .suis::after {
        transition: none;
    }

    .kad-pratonton:hover .helai-depan,
    .kad-pratonton.sedia .helai-depan {
        transform: none;
    }

    .kad-pratonton:hover .helai-1,
    .kad-pratonton.sedia .helai-1 {
        transform: translateY(10px) scale(.94);
    }

    .kad-pratonton:hover .helai-2,
    .kad-pratonton.sedia .helai-2 {
        transform: translateY(19px) scale(.88);
    }

    .semak svg,
    .avatar-semak,
    .avatar-teks,
    .lencana-huruf,
    .lencana-semak,
    .cip-titik svg {
        transform: none !important;
        filter: none !important;
        transition: opacity 150ms ease;
    }

    .menu-enter-from,
    .menu-leave-to,
    .pudar-enter-from,
    .pudar-leave-to {
        transform: none;
        filter: none;
    }
}

@media (prefers-reduced-transparency: reduce) {

    .bar-tindakan,
    .menu,
    .segmen {
        background: #fff;
        -webkit-backdrop-filter: none;
        backdrop-filter: none;
    }

    .dark .bar-tindakan,
    .dark .menu,
    .dark .segmen {
        background: #1A1826;
    }
}
</style>
