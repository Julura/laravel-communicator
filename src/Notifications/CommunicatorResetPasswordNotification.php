<?php

namespace Julura\LaravelCommunicator\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPasswordNotification;

/**
 * Drop-in replacement for Illuminate\Auth\Notifications\ResetPassword that
 * sends via the Communicator API when enabled, falling back to Laravel's
 * normal 'mail' channel (SMTP/whatever MAIL_MAILER is configured) otherwise.
 *
 * Use the SendsAuthNotificationsViaCommunicator trait on your User model to
 * wire this in automatically, or call it directly:
 *
 *   $user->notify(new CommunicatorResetPasswordNotification($token));
 */
class CommunicatorResetPasswordNotification extends BaseResetPasswordNotification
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
        $url = $this->resetUrl($notifiable);
        $expireMinutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return [
            'to' => method_exists($notifiable, 'routeNotificationFor')
                ? $notifiable->routeNotificationFor('mail', $this)
                : $notifiable->email,
            'subject' => 'Reset Password Notification',
            'text' => implode("\n\n", [
                'You are receiving this email because we received a password reset request for your account.',
                "Reset your password: {$url}",
                "This password reset link will expire in {$expireMinutes} minutes.",
                'If you did not request a password reset, no further action is required.',
            ]),
        ];
    }
}
