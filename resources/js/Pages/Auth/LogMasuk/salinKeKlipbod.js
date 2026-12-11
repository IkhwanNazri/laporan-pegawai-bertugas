// navigator.clipboard hanya wujud di HTTPS; di HTTP (alamat IP pelayan) guna cara lama
export const salinKeKlipbod = async (teks) => {
    if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(teks)
        return
    }
    const kotak = document.createElement('textarea')
    kotak.value = teks
    kotak.setAttribute('readonly', '')
    Object.assign(kotak.style, { position: 'fixed', top: '0', left: '0', opacity: '0' })
    document.body.appendChild(kotak)
    kotak.focus()
    kotak.setSelectionRange(0, teks.length) // iOS perlukan julat pilihan
    const ok = document.execCommand('copy')
    document.body.removeChild(kotak)
    if (!ok) throw new Error('salin gagal')
}
