<?php

namespace Julura\LaravelCommunicator\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class CommunicatorSmsClient
{
    /**
     * Send an SMS notification via the Communicator API.
     *
     * @param  array<string, mixed>|null  $metadata  Arbitrary JSON, stored on the notification row for your own traceability.
     * @param  string|null  $idempotencyKey  Unique per project; a duplicate key returns the original notification instead of sending again.
     */
    public function send(
        string $to,
        string $message,
        ?string $senderId = null,
        ?array $metadata = null,
        ?string $idempotencyKey = null,
    ): void {
        $token = $this->token();
        $url = $this->baseUrl().'/api/v1/sms-notifications';

        $payload = array_filter([
            'to' => $to,
            'message' => $message,
            'sender_id' => $senderId ?? config('communicator.sms_sender_id'),
            'metadata' => $metadata,
            'idempotency_key' => $idempotencyKey,
        ], static fn ($value) => $value !== null);

        $response = Http::withToken($token)
            ->asForm()
            ->acceptJson()
            ->timeout((int) config('communicator.timeout', 30))
            ->post($url, $payload);

        if ($response->failed()) {
            throw new RuntimeException(
                'Communicator SMS API request failed ('.$response->status().'): '.$response->body()
            );
        }
    }

    private function token(): string
    {
        $token = config('communicator.token');
        if (! is_string($token) || $token === '') {
            throw new InvalidArgumentException('COMMUNICATOR_API_TOKEN is not set.');
        }

        return $token;
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('communicator.url', 'https://sndng.co.za'), '/');
    }
}
