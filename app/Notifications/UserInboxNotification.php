<?php

namespace App\Notifications;

use App\Models\LaporanBertugas;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi peti masuk Pegawai Bertugas (database sahaja).
 * E-mel sebenar (jika ada) dihantar berasingan, cth. JadualBertugasMail.
 *
 * kategori: jadual | peringatan | disahkan | ditolak | selesai | tindakan | kemaskini
 */
class UserInboxNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $tajuk,
        protected string $mesej,
        protected string $kategori = 'kemaskini',
        protected string $url = '#',
        protected array $tambahan = [],
    ) {}

    /**
     * Maklumkan pemilik laporan (pegawai dalam jadual) tentang perubahan status.
     */
    public static function kepadaPemilikLaporan(LaporanBertugas $laporan, string $tajuk, string $mesej, string $kategori): void
    {
        $pemilik = $laporan->jadual?->pegawai;
        if (! $pemilik) {
            return;
        }

        $pemilik->notify(new self($tajuk, $mesej, $kategori, route('user.laporan.index'), [
            'kodLaporan' => $laporan->kod_laporan,
            'laporan_id' => $laporan->id,
        ]));
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'tajuk' => $this->tajuk,
            'mesej' => $this->mesej,
            'kategori' => $this->kategori,
            'url' => $this->url,
            ...$this->tambahan,
        ];
    }
}
