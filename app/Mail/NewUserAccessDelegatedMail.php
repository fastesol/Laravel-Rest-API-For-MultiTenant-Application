<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Password;

class NewUserAccessDelegatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $tenantName,
        public array $roleNames,
        public string $passwordResetToken
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Welcome to {$this->tenantName} - Set Your Password",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-user-access-delegated',
            with: [
                'user' => $this->user,
                'tenantName' => $this->tenantName,
                'roleNames' => $this->roleNames,
                'passwordResetUrl' => config('app.frontend_url') . '/reset-password?token=' . $this->passwordResetToken . '&email=' . $this->user->email,
            ],
        );
    }
} 