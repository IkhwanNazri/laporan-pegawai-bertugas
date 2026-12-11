/**
 * State dikongsi borang jadual PKA (harian / mingguan).
 * Form.vue memanggil sediakanBorangJadual(props); komponen anak memanggil useBorangJadual().
 */
import { computed, inject, nextTick, provide, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { blokTarikh, ddmmyyyy, hariDari, isninBagi, labelMinggu, toYmd } from './utiliti'

const KUNCI = Symbol('borangJadual')

export const useBorangJadual = () => inject(KUNCI)

const ikutNama = (a, b) => a.name.localeCompare(b.name)

export const sediakanBorangJadual = (props) => {
    const isMingguan = props.jenis === 'mingguan'
    const isEdit = !!props.jadual
    const today = new Date()
    const monday = isninBagi(today)

    // ---------------- Borang ----------------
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
        form.minggu = labelMinggu(mula)
    }

    if (isMingguan) {
        if (!form.tarikh_mula) form.tarikh_mula = toYmd(monday)
        const tamatAsal = form.tarikh_tamat
        onTarikhMula()
        if (isEdit && tamatAsal) form.tarikh_tamat = tamatAsal
    }
    watch(() => form.tarikh_mula, onTarikhMula)

    const submit = () => (isEdit ? form.put(`/pka/jadual/${props.jadual.id}`) : form.post('/pka/jadual'))

    // ---------------- Bahagian & pegawai ----------------
    const bahagianId = ref(props.jadual?.bahagian_personel_id ?? '')
    const bahagianBuka = ref(props.jadual?.bahagian_personel_id ?? '')
    const carian = ref('')

    const cariPegawai = (nokp) => props.pegawais.find(p => p.nokp === nokp) ?? null
    const cariBahagian = (id) => props.bahagians.find(b => b.id === id)

    const bahagianDipilih = computed(() => cariBahagian(bahagianId.value) ?? null)
    const pegawaiDipilih = computed(() => cariPegawai(form.pegawai_nokp))
    const pegawaiGanti = computed(() => cariPegawai(form.pegawai_ganti_nokp))

    // Pegawai ganti: bahagian yang sama, tidak termasuk pegawai bertugas
    const senaraiGanti = computed(() => (bahagianId.value ? props.pegawais : [])
        .filter(p => p.bahagian_id === bahagianId.value && p.nokp !== form.pegawai_nokp)
        .sort(ikutNama))

    const pegawaiIkutBahagian = computed(() => {
        const peta = {}
        for (const p of props.pegawais) (peta[p.bahagian_id] ??= []).push(p)
        for (const k in peta) peta[k].sort(ikutNama)
        return peta
    })
    const pegawaiUntuk = (id) => pegawaiIkutBahagian.value[id] ?? []
    const namaBahagian = (id) => {
        const b = cariBahagian(id)
        return b?.singkatan || b?.nama || ''
    }
    const namaPenuhBahagian = (id) => cariBahagian(id)?.nama ?? ''

    const carianAktif = computed(() => carian.value.trim().length >= 2)
    const hasilCarian = computed(() => {
        if (!carianAktif.value) return []
        const kata = carian.value.trim().toLowerCase()
        return props.pegawais
            .filter(p => [p.name, p.nokp, p.jawatan, p.gred].some(v => (v ?? '').toLowerCase().includes(kata)))
            .sort(ikutNama)
            .slice(0, 40)
    })

    // Tukar bahagian -> kosongkan pilihan lama
    watch(bahagianId, () => {
        form.pegawai_nokp = ''
        form.pegawai_ganti_nokp = ''
        carian.value = ''
    })
    watch(() => form.pegawai_nokp, (nokp) => {
        if (form.pegawai_ganti_nokp === nokp) form.pegawai_ganti_nokp = ''
    })

    // Pilih pegawai: bahagian ikut pegawai secara automatik. Tekan sekali lagi = nyahpilih.
    const pilihPegawai = async (p) => {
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
    const bukaBahagian = (id) => { bahagianBuka.value = id }

    // Mod edit: pegawai asal mungkin tidak lagi layak (tidak aktif / gred melebihi had)
    const pegawaiAsalTiada = isEdit && !!props.jadual?.pegawai_nokp && !cariPegawai(props.jadual.pegawai_nokp)

    // ---------------- Langkah (wizard) ----------------
    const langkah = ref('A')
    const arah = ref('depan')
    const keLangkah = (k) => {
        if (k === langkah.value) return
        arah.value = k === 'B' ? 'depan' : 'belakang'
        langkah.value = k
    }

    const langkahA = computed(() => !!form.pegawai_nokp)
    const langkahB = computed(() => !!form.aras && (isMingguan ? !!(form.minggu && form.tarikh_mula && form.tarikh_tamat) : !!form.tarikh))
    const lengkap = computed(() => langkahA.value && langkahB.value)
    const semakan = computed(() => [
        { label: 'Bahagian', ok: !!bahagianId.value },
        { label: 'Pegawai', ok: langkahA.value },
        { label: 'Aras', ok: !!form.aras },
        { label: 'Tarikh', ok: isMingguan ? !!form.tarikh_mula : !!form.tarikh },
    ])
    const bilLengkap = computed(() => semakan.value.filter(s => s.ok).length)

    // Ralat dari pelayan: bawa ke langkah yang berkaitan
    watch(() => form.errors, (e) => {
        if (!Object.keys(e).length) return
        keLangkah(e.pegawai_nokp ? 'A' : 'B')
    })

    // ---------------- Tarikh untuk pratonton ----------------
    const tarikhPratonton = computed(() => {
        if (isMingguan) return form.tarikh_mula ? `${ddmmyyyy(form.tarikh_mula)} – ${ddmmyyyy(form.tarikh_tamat)}` : ''
        return form.tarikh ? `${ddmmyyyy(form.tarikh)} (${hariDari(form.tarikh)})` : ''
    })
    const tarikhPentas = computed(() => blokTarikh(isMingguan ? form.tarikh_mula : form.tarikh))

    const senaraiLangkah = computed(() => [
        { kunci: 'A', tajuk: 'Pegawai bertugas', ringkas: pegawaiDipilih.value?.name ?? 'Belum dipilih', siap: langkahA.value },
        { kunci: 'B', tajuk: 'Butiran tugas', ringkas: tarikhPratonton.value || (isMingguan ? 'Aras dan minggu' : 'Aras dan tarikh'), siap: langkahB.value },
    ])

    // ---------------- Intai: pratonton ikut tetikus sebelum memilih ----------------
    const intaiPegawai = ref(null)
    const intaiTarikh = ref('')
    const intaiDenganTetikus = (e, fn) => { if (e.pointerType === 'mouse') fn() }
    const intaiPegawaiMasuk = (e, p) => intaiDenganTetikus(e, () => { intaiPegawai.value = p })
    const intaiPegawaiKeluar = () => { intaiPegawai.value = null }
    const intaiTarikhMasuk = (e, ymd) => intaiDenganTetikus(e, () => { intaiTarikh.value = ymd })
    const intaiTarikhKeluar = () => { intaiTarikh.value = '' }

    const pegawaiPapar = computed(() => intaiPegawai.value ?? pegawaiDipilih.value)
    const tarikhPentasPapar = computed(() => blokTarikh(isMingguan ? form.tarikh_mula : (intaiTarikh.value || form.tarikh)))
    const sedangIntai = computed(() =>
        (!!intaiPegawai.value && intaiPegawai.value.nokp !== form.pegawai_nokp) ||
        (!!intaiTarikh.value && intaiTarikh.value !== form.tarikh))
    // Lepas memilih / tukar langkah, kosongkan intai
    watch([() => form.pegawai_nokp, () => form.tarikh, langkah], () => { intaiPegawai.value = null; intaiTarikh.value = '' })

    const borang = {
        props, isMingguan, isEdit, today, monday,
        form, submit,
        bahagianId, bahagianBuka, bukaBahagian, carian, carianAktif, hasilCarian,
        bahagianDipilih, pegawaiDipilih, pegawaiGanti, senaraiGanti, pegawaiAsalTiada,
        pegawaiUntuk, namaBahagian, namaPenuhBahagian, pilihPegawai,
        langkah, arah, keLangkah, langkahA, langkahB, lengkap, semakan, bilLengkap, senaraiLangkah,
        tarikhPratonton, tarikhPentas,
        intaiPegawai, intaiTarikh, intaiPegawaiMasuk, intaiPegawaiKeluar, intaiTarikhMasuk, intaiTarikhKeluar,
        pegawaiPapar, tarikhPentasPapar, sedangIntai,
    }
    provide(KUNCI, borang)
    return borang
}
