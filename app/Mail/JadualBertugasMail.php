<?php

namespace App\Mail;

use App\Models\Jadual;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class JadualBertugasMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Jadual $jadual
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Jadual Pegawai Bertugas: ' . self::tempoh($this->jadual),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.jadual-bertugas',
            with: ['tempoh' => self::tempoh($this->jadual), 'urlSistem' => url('/user/jadual')],
        );
    }

    /** Cth. "3 Disember 2026 (Khamis)" atau "7 Disember 2026 (Isnin) hingga 11 Disember 2026 (Jumaat)" */
    public static function tempoh(Jadual $jadual): string
    {
        $format = fn ($t) => Carbon::parse($t)->locale('ms')->translatedFormat('j F Y (l)');

        return $jadual->jenis === 'mingguan' && $jadual->tarikh_mula
            ? $format($jadual->tarikh_mula) . ' hingga ' . $format($jadual->tarikh_tamat)
            : $format($jadual->tarikh);
    }
}
