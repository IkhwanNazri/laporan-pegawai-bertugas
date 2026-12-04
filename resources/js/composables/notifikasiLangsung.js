import { reactive } from 'vue'

/**
 * Bilangan notifikasi belum dibaca yang dikemas kini secara langsung oleh IslandNotifikasi
 * (semakan berkala /notifikasi/terkini). null = guna nilai dari page (props.unreadCount).
 */
export const notifikasiLangsung = reactive({ belumDibaca: null })
