<?php

namespace App\Mail;

use App\Models\Jadual;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Dihantar kepada pegawai pengganti apabila dia dipilih (oleh PKA atau pegawai bertugas) */
class PenggantiBertugasMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Jadual $jadual,
        public ?string $dipilihOleh = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pegawai Pengganti Bertugas: ' . JadualBertugasMail::tempoh($this->jadual));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.pengganti-bertugas', with: ['urlSistem' => url('/user/jadual')]);
    }
}
