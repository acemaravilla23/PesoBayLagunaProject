<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class MobileEmailVerificationNotification extends VerifyEmail
{
    /**
     * Get the verification URL for the given notifiable.
     */
    protected function verificationUrl($notifiable)
    {
        return URL::temporarySignedRoute(
            'mobile.verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verify Your PESO Bay Laguna Account')
            ->greeting('Welcome to PESO Bay Laguna!')
            ->line('Thank you for registering with the PESO Bay Laguna scholarship program.')
            ->line('Please click the button below to verify your email address and activate your New Applicant account.')
            ->action('Verify Email Address', $verificationUrl)
            ->line('After verification, return to the PESO Bay Laguna mobile app to log in and manage your scholarship application.')
            ->line('If you did not create an account, no further action is required.')
            ->salutation('Best regards, PESO Bay Laguna Team');
    }
}
