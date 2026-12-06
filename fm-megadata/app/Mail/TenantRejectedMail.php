<?php

namespace App\Mail;

use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Dikirim lewat antrean (Mail::queue) oleh TenantRegistrationService. */
class TenantRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Tenant $tenant, public readonly string $reason) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Pendaftaran {$this->tenant->name} belum dapat disetujui");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.tenant-rejected');
    }
}
