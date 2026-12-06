<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class AdminEmailVerificationNotification extends VerifyEmail
{
    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verify Your PESO Bay Laguna Admin Account')
            ->greeting('Welcome, Administrator!')
            ->line('Thank you for registering as an administrator for the PESO Bay Laguna scholarship management system.')
            ->line('Please click the button below to verify your email address and activate your admin account.')
            ->action('Verify Email Address', $verificationUrl)
            ->line('After verification, you will have full access to the admin dashboard to manage scholarship programs, applicants, and scholars.')
            ->line('If you did not create this account, please contact the system administrator immediately.')
            ->salutation('Best regards, PESO Bay Laguna Team');
    }
}
