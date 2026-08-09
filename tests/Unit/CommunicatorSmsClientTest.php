<?php

use Illuminate\Support\Facades\Http;
use Julura\LaravelCommunicator\Services\CommunicatorSmsClient;

beforeEach(function () {
    config([
        'communicator.url' => 'https://sndng.co.za',
        'communicator.token' => 'test-token',
    ]);
});

it('posts form data to the communicator sms endpoint with a bearer token', function () {
    Http::fake([
        'https://sndng.co.za/api/v1/sms-notifications' => Http::response(['ok' => true], 200),
    ]);

    (new CommunicatorSmsClient)->send('+27821234567', 'Your OTP is 1234');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://sndng.co.za/api/v1/sms-notifications'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['to'] === '+27821234567'
            && $request['message'] === 'Your OTP is 1234';
    });
});

it('falls back to the configured default sender id', function () {
    config(['communicator.sms_sender_id' => 'WasteCartel']);

    Http::fake(['*' => Http::response(['ok' => true], 200)]);

    (new CommunicatorSmsClient)->send('+27821234567', 'Hi');

    Http::assertSent(fn ($request) => $request['sender_id'] === 'WasteCartel');
});

it('lets an explicit sender id override the default', function () {
    config(['communicator.sms_sender_id' => 'WasteCartel']);

    Http::fake(['*' => Http::response(['ok' => true], 200)]);

    (new CommunicatorSmsClient)->send('+27821234567', 'Hi', senderId: 'Override');

    Http::assertSent(fn ($request) => $request['sender_id'] === 'Override');
});

it('throws when the api returns an error status', function () {
    Http::fake([
        'https://sndng.co.za/api/v1/sms-notifications' => Http::response(['error' => 'nope'], 422),
    ]);

    (new CommunicatorSmsClient)->send('+27821234567', 'Hi');
})->throws(RuntimeException::class);
