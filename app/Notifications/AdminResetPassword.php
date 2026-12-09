<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;

/** Password reset mail whose link points at the Angular admin reset page. */
class AdminResetPassword extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        return rtrim(config('portfolio.frontend_url'), '/')
            . '/admin/reset-password?token=' . urlencode($this->token)
            . '&email=' . urlencode($notifiable->getEmailForPasswordReset());
    }
}
