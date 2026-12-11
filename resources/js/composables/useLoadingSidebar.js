// Penanda: lawatan Inertia seterusnya datang daripada klik sidebar.
// LoadingGlobal hanya papar animasi loading untuk lawatan yang ditanda ini.
let dariSidebar = false
let pemasa = null

// Penanda luput sendiri (cth. Ctrl+klik buka tab baharu: tiada lawatan di tab ini)
export const tandaKlikSidebar = () => {
    dariSidebar = true
    clearTimeout(pemasa)
    pemasa = setTimeout(() => { dariSidebar = false }, 1000)
}

// Ambil & kosongkan penanda (sekali guna)
export const ambilTandaSidebar = () => {
    const ada = dariSidebar
    dariSidebar = false
    return ada
}
