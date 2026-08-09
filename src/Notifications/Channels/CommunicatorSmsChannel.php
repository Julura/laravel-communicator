<?php

namespace Julura\LaravelCommunicator\Notifications\Channels;

use Illuminate\Notifications\Notification;
use InvalidArgumentException;
use Julura\LaravelCommunicator\Services\CommunicatorSmsClient;

/**
 * Notification channel name: "communicator-sms".
 *
 * Any notification routed through this channel must implement
 * toCommunicatorSms($notifiable): array with keys:
 *   - to (string, optional — falls back to the notifiable's "phone" attribute)
 *   - message (string, required)
 *   - sender_id, metadata, idempotency_key (optional)
 */
class CommunicatorSmsChannel
{
    public function __construct(
        private CommunicatorSmsClient $client
    ) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toCommunicatorSms')) {
            return;
        }

        /** @var array{to?: string, message: string, sender_id?: string, metadata?: array<string, mixed>, idempotency_key?: string} $payload */
        $payload = $notification->toCommunicatorSms($notifiable);

        $to = $payload['to'] ?? (method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('communicator-sms', $notification) : null) ?? ($notifiable->phone ?? null);

        if (! is_string($to) || $to === '') {
            throw new InvalidArgumentException('No phone recipient for Communicator SMS notification.');
        }

        $this->client->send(
            to: $to,
            message: $payload['message'],
            senderId: $payload['sender_id'] ?? null,
            metadata: $payload['metadata'] ?? null,
            idempotencyKey: $payload['idempotency_key'] ?? null,
        );
    }
}
