<?php

namespace App\Mail\Sistem;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * FR-SYS-01 #3/#4/#6: pengingat terjadwal tidak selalu terikat pada satu
 * pesanan (mis. stok menipis), jadi isinya dibawa langsung sebagai teks.
 */
class PengingatMail extends Mailable
{
    public function __construct(public string $judul, public string $pesan) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->judul);
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>'.e($this->pesan).'</p>');
    }
}
