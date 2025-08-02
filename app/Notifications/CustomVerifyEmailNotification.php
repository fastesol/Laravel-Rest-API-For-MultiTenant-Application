<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Carbon;

class CustomVerifyEmailNotification extends VerifyEmail
{
    protected function verificationUrl($notifiable)
    {
        $appUrl = config('app.frontend_url', 'http://localhost:3000');
        $temporarySignedURL = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(config('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
        $parsed = parse_url($temporarySignedURL);
        // Build /verify/{id}/{hash} path for frontend
        // backend url will be /api/email/verify/{id}/{hash}
        $frontendPath = '/verify/' . $notifiable->getKey() . '/' . sha1($notifiable->getEmailForVerification());
        $frontendUrl = rtrim($appUrl, '/') . $frontendPath;
        if (isset($parsed['query'])) {
            $frontendUrl .= '?' . $parsed['query'];
        }
        return $frontendUrl;
    }
} 