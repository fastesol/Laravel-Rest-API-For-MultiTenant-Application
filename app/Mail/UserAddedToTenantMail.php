<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserAddedToTenantMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $tenantName,
        public array $roleNames
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Welcome to {$this->tenantName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.user-added-to-tenant',
            with: [
                'user' => $this->user,
                'tenantName' => $this->tenantName,
                'roleNames' => $this->roleNames,
            ],
        );
    }
} 