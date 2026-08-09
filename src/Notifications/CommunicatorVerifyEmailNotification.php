<?php

namespace Julura\LaravelCommunicator\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmailNotification;

/**
 * Drop-in replacement for Illuminate\Auth\Notifications\VerifyEmail that
 * sends via the Communicator API when enabled, falling back to Laravel's
 * normal 'mail' channel otherwise.
 *
 * Use the SendsAuthNotificationsViaCommunicator trait on your User model to
 * wire this in automatically, or call it directly:
 *
 *   $user->notify(new CommunicatorVerifyEmailNotification());
 */
class CommunicatorVerifyEmailNotification extends BaseVerifyEmailNotification
{
    /**
     * @return array<int, string>
     */
    public function via($notifiable)
    {
        return config('communicator.enabled', false) ? ['communicator'] : ['mail'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toCommunicator(object $notifiable): array
    {
        $url = $this->verificationUrl($notifiable);

        return [
            'to' => method_exists($notifiable, 'routeNotificationFor')
                ? $notifiable->routeNotificationFor('mail', $this)
                : $notifiable->email,
            'subject' => 'Verify Email Address',
            'text' => implode("\n\n", [
                'Please click the link below to verify your email address.',
                "Verify email address: {$url}",
                'If you did not create an account, no further action is required.',
            ]),
        ];
    }
}
