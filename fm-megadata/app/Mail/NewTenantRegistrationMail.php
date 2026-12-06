<?php

namespace App\Mail;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Dikirim lewat antrean (Mail::queue) oleh TenantRegistrationService. */
class NewTenantRegistrationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Tenant $tenant, public readonly User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Pendaftaran baru: {$this->tenant->name} menunggu persetujuan");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-tenant-registration');
    }
}
