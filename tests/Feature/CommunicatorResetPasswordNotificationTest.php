<?php

use Illuminate\Support\Facades\Http;
use Julura\LaravelCommunicator\Notifications\CommunicatorResetPasswordNotification;
use Julura\LaravelCommunicator\Tests\Fixtures\NotifiableStub;

it('sends via communicator when enabled', function () {
    config([
        'communicator.enabled' => true,
        'communicator.url' => 'https://sndng.co.za',
        'communicator.token' => 'test-token',
    ]);
    Http::fake(['*' => Http::response(['ok' => true], 200)]);

    (new NotifiableStub('a@example.com'))->notify(new CommunicatorResetPasswordNotification('the-token'));

    Http::assertSent(function ($request) {
        return $request->url() === 'https://sndng.co.za/api/v1/email-notifications'
            && $request['to'] === 'a@example.com'
            && $request['subject'] === 'Reset Password Notification'
            && str_contains($request['text'], 'the-token');
    });
});

it('falls back to the mail channel when communicator is disabled', function () {
    config(['communicator.enabled' => false]);
    Illuminate\Support\Facades\Notification::fake();

    $user = new NotifiableStub('a@example.com');
    $user->notify(new CommunicatorResetPasswordNotification('the-token'));

    Illuminate\Support\Facades\Notification::assertSentTo(
        $user,
        CommunicatorResetPasswordNotification::class,
        fn ($notification) => in_array('mail', $notification->via($user), true)
    );
});
