import { ref, onMounted, onBeforeUnmount } from 'vue'

// Sama dengan breakpoint `md` Tailwind: bawah 768px dikira telefon.
const QUERY = '(max-width: 767px)'

export const useIsMobile = () => {
    const media = window.matchMedia(QUERY)
    const isMobile = ref(media.matches)
    const kemaskini = (e) => { isMobile.value = e.matches }

    onMounted(() => media.addEventListener('change', kemaskini))
    onBeforeUnmount(() => media.removeEventListener('change', kemaskini))

    return isMobile
}
