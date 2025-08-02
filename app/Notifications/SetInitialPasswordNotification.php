<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;

class SetInitialPasswordNotification extends Notification
{
    public $token;
    public $tenantName;

    public function __construct($token, $tenantName = null)
    {
        $this->token = $token;
        $this->tenantName = $tenantName;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $url = config('app.frontend_url') . '/set-password?token=' . $this->token . '&email=' . urlencode($notifiable->getEmailForPasswordReset());

        $message = (new MailMessage)
            ->subject(Lang::get('Set Your Password'))
            ->line(Lang::get('You have been added to a new organization.'));

        if ($this->tenantName) {
            $message->line(Lang::get('Organization: :tenant', ['tenant' => $this->tenantName]));
        }

        $message->line(Lang::get('Please set your password to access your account.'))
            ->action(Lang::get('Set Password'), $url)
            ->line(Lang::get('This password reset link will expire in :count minutes.', ['count' => config('auth.passwords.users.expire')]));

        return $message;
    }
} 