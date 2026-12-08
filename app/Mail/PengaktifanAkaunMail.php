<?php

namespace App\Mail;

use App\Http\Controllers\Auth\PengaktifanController;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Pengaktifan: kata laluan dijana dihantar terus ($kataLaluan).
 * Lupa kata laluan: pautan sekali guna untuk menetapkan kata laluan baharu ($pautan).
 */
class PengaktifanAkaunMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public ?string $pautan = null,
        public ?string $kataLaluan = null,
        public ?string $pautanSalin = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->kataLaluan
                ? 'Pengaktifan Akaun: Sistem Pegawai Bertugas'
                : 'Set Semula Kata Laluan: Sistem Pegawai Bertugas',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.pengaktifan-akaun', with: [
            'minit' => PengaktifanController::TEMPOH_PAUTAN_MINIT,
            'hari' => User::TEMPOH_KATA_LALUAN_DIJANA_HARI,
            'tamat' => $this->user->kata_laluan_tamat_pada?->format('d/m/Y'),
            'urlLogin' => url('/login'),
            'noIcSorok' => strlen((string) $this->user->no_ic) > 8
                ? substr($this->user->no_ic, 0, 6) . '-**-' . substr($this->user->no_ic, -4)
                : $this->user->no_ic,
        ]);
    }
}
