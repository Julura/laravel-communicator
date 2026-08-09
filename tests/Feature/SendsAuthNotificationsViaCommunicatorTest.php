<?php

use Illuminate\Support\Facades\Notification;
use Julura\LaravelCommunicator\Concerns\SendsAuthNotificationsViaCommunicator;
use Julura\LaravelCommunicator\Notifications\CommunicatorResetPasswordNotification;
use Julura\LaravelCommunicator\Notifications\CommunicatorVerifyEmailNotification;
use Julura\LaravelCommunicator\Tests\Fixtures\NotifiableStub;

class UserWithCommunicatorAuth extends NotifiableStub
{
    use SendsAuthNotificationsViaCommunicator;
}

it('sends the communicator-aware reset password notification', function () {
    Notification::fake();

    $user = new UserWithCommunicatorAuth('a@example.com');
    $user->sendPasswordResetNotification('a-token');

    Notification::assertSentTo($user, CommunicatorResetPasswordNotification::class);
});

it('sends the communicator-aware verify email notification', function () {
    Notification::fake();

    $user = new UserWithCommunicatorAuth('a@example.com');
    $user->sendEmailVerificationNotification();

    Notification::assertSentTo($user, CommunicatorVerifyEmailNotification::class);
});
