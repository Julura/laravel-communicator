<?php

use Illuminate\Support\Facades\Http;
use Julura\LaravelCommunicator\Services\CommunicatorEmailClient;

beforeEach(function () {
    config([
        'communicator.url' => 'https://sndng.co.za',
        'communicator.token' => 'test-token',
    ]);
});

it('posts form data to the communicator email endpoint with a bearer token', function () {
    Http::fake([
        'https://sndng.co.za/api/v1/email-notifications' => Http::response(['ok' => true], 200),
    ]);

    (new CommunicatorEmailClient)->send('a@example.com', 'Subject line', "Line one\nLine two");

    Http::assertSent(function ($request) {
        return $request->url() === 'https://sndng.co.za/api/v1/email-notifications'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['to'] === 'a@example.com'
            && $request['subject'] === 'Subject line'
            && $request['text'] === "Line one\nLine two"
            && ! isset($request['html']);
    });
});

it('supports html body, reply-to, metadata, and idempotency key', function () {
    Http::fake([
        'https://sndng.co.za/api/v1/email-notifications' => Http::response(['ok' => true], 200),
    ]);

    (new CommunicatorEmailClient)->send(
        to: 'a@example.com',
        subject: 'S',
        html: '<p>Hi</p>',
        replyTo: 'support@example.com',
        metadata: ['order_id' => 42],
        idempotencyKey: 'order-42-shipped',
    );

    Http::assertSent(function ($request) {
        return $request['html'] === '<p>Hi</p>'
            && $request['reply_to'] === 'support@example.com'
            && $request['metadata']['order_id'] === 42
            && $request['idempotency_key'] === 'order-42-shipped'
            && ! isset($request['text']);
    });
});

it('throws when neither html nor text is given', function () {
    (new CommunicatorEmailClient)->send('a@example.com', 'Subject');
})->throws(InvalidArgumentException::class);

it('throws when the api returns an error status', function () {
    Http::fake([
        'https://sndng.co.za/api/v1/email-notifications' => Http::response(['error' => 'nope'], 422),
    ]);

    (new CommunicatorEmailClient)->send('a@example.com', 'S', 'T');
})->throws(RuntimeException::class);

it('throws when no api token is configured', function () {
    config(['communicator.token' => null]);

    (new CommunicatorEmailClient)->send('a@example.com', 'S', 'T');
})->throws(InvalidArgumentException::class, 'COMMUNICATOR_API_TOKEN is not set.');
