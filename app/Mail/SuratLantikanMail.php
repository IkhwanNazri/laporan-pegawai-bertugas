<?php

namespace App\Mail;

use App\Models\SuratLantikan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Dihantar kepada PKA / PPKJ apabila Admin memuat naik surat lantikan */
class SuratLantikanMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SuratLantikan $surat,
        public string $namaPeranan,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Surat Lantikan ' . $this->namaPeranan);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.surat-lantikan',
            with: ['urlSistem' => route('surat-lantikan.index')],
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromStorageDisk(SuratLantikan::DISK, $this->surat->fail_lantikan)->as($this->surat->nama_fail_lantikan),
        ];
    }
}
