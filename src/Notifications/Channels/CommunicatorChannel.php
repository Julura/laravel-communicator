<?php

namespace Julura\LaravelCommunicator\Notifications\Channels;

use Illuminate\Notifications\Notification;
use InvalidArgumentException;
use Julura\LaravelCommunicator\Services\CommunicatorEmailClient;

/**
 * Notification channel name: "communicator".
 *
 * Any notification routed through this channel must implement
 * toCommunicator($notifiable): array with keys:
 *   - to (string, optional — falls back to the notifiable's "mail" route)
 *   - subject (string, required)
 *   - text and/or html (string, at least one required)
 *   - reply_to, metadata, idempotency_key (optional)
 */
class CommunicatorChannel
{
    public function __construct(
        private CommunicatorEmailClient $client
    ) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toCommunicator')) {
            return;
        }

        /** @var array{to?: string, subject: string, text?: string, html?: string, reply_to?: string, metadata?: array<string, mixed>, idempotency_key?: string} $payload */
        $payload = $notification->toCommunicator($notifiable);

        $to = $payload['to'] ?? $notifiable->routeNotificationFor('mail', $notification);

        if (! is_string($to) || $to === '') {
            throw new InvalidArgumentException('No email recipient for Communicator notification.');
        }

        $this->client->send(
            to: $to,
            subject: $payload['subject'],
            text: $payload['text'] ?? null,
            html: $payload['html'] ?? null,
            replyTo: $payload['reply_to'] ?? null,
            metadata: $payload['metadata'] ?? null,
            idempotencyKey: $payload['idempotency_key'] ?? null,
        );
    }
}
