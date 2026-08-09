<?php

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Julura\LaravelCommunicator\Tests\Fixtures\NotifiableStub;

beforeEach(function () {
    config([
        'communicator.url' => 'https://sndng.co.za',
        'communicator.token' => 'test-token',
    ]);
});

class CommunicatorTestNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['communicator'];
    }

    public function toCommunicator(object $notifiable): array
    {
        return ['subject' => 'Hello', 'text' => 'World'];
    }
}

class CommunicatorSmsTestNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['communicator-sms'];
    }

    public function toCommunicatorSms(object $notifiable): array
    {
        return ['message' => 'Your code is 4242'];
    }
}

it('dispatches an email notification through the communicator email endpoint', function () {
    Http::fake(['https://sndng.co.za/api/v1/email-notifications' => Http::response(['ok' => true], 200)]);

    (new NotifiableStub('a@example.com'))->notify(new CommunicatorTestNotification);

    Http::assertSent(fn ($request) => $request['to'] === 'a@example.com' && $request['subject'] === 'Hello' && $request['text'] === 'World');
});

it('falls back to the notifiable mail route when toCommunicator omits "to"', function () {
    Http::fake(['*' => Http::response(['ok' => true], 200)]);

    (new NotifiableStub('fallback@example.com'))->notify(new CommunicatorTestNotification);

    Http::assertSent(fn ($request) => $request['to'] === 'fallback@example.com');
});

it('dispatches an sms notification through the communicator sms endpoint', function () {
    Http::fake(['https://sndng.co.za/api/v1/sms-notifications' => Http::response(['ok' => true], 200)]);

    (new NotifiableStub('a@example.com', phone: '+27821234567'))->notify(new CommunicatorSmsTestNotification);

    Http::assertSent(fn ($request) => $request['to'] === '+27821234567' && $request['message'] === 'Your code is 4242');
});
