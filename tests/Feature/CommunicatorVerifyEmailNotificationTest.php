<?php

use Illuminate\Support\Facades\Http;
use Julura\LaravelCommunicator\Notifications\CommunicatorVerifyEmailNotification;
use Julura\LaravelCommunicator\Tests\Fixtures\NotifiableStub;

it('sends via communicator when enabled', function () {
    config([
        'communicator.enabled' => true,
        'communicator.url' => 'https://sndng.co.za',
        'communicator.token' => 'test-token',
    ]);
    Http::fake(['*' => Http::response(['ok' => true], 200)]);

    (new NotifiableStub('a@example.com'))->notify(new CommunicatorVerifyEmailNotification);

    Http::assertSent(function ($request) {
        return $request->url() === 'https://sndng.co.za/api/v1/email-notifications'
            && $request['to'] === 'a@example.com'
            && $request['subject'] === 'Verify Email Address';
    });
});

it('falls back to the mail channel when communicator is disabled', function () {
    config(['communicator.enabled' => false]);

    $notification = new CommunicatorVerifyEmailNotification;

    expect($notification->via(new NotifiableStub('a@example.com')))->toBe(['mail']);
});
