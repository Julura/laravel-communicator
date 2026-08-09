<?php

namespace Julura\LaravelCommunicator\Concerns;

use Julura\LaravelCommunicator\Notifications\CommunicatorResetPasswordNotification;
use Julura\LaravelCommunicator\Notifications\CommunicatorVerifyEmailNotification;

/**
 * Add to your User model (alongside Illuminate\Notifications\Notifiable) to
 * route the built-in password-reset and email-verification notifications
 * through Communicator (when enabled) instead of always using SMTP:
 *
 *   use Julura\LaravelCommunicator\Concerns\SendsAuthNotificationsViaCommunicator;
 *
 *   class User extends Authenticatable
 *   {
 *       use SendsAuthNotificationsViaCommunicator;
 *   }
 *
 * Both overridden methods are the exact same extension points
 * Illuminate\Auth\Passwords\CanResetPassword and
 * Illuminate\Auth\MustVerifyEmail already expose for this purpose — this
 * trait just points them at the Communicator-aware notification classes.
 */
trait SendsAuthNotificationsViaCommunicator
{
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CommunicatorResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new CommunicatorVerifyEmailNotification());
    }
}
