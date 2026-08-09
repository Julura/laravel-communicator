<?php

namespace Julura\LaravelCommunicator\Services;

use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class CommunicatorEmailClient
{
    /**
     * Send an email notification via the Communicator API.
     *
     * Exactly one of $html or $text must be given (the API requires at
     * least one of the two).
     *
     * @param  array<string, mixed>|null  $metadata  Arbitrary JSON, stored on the notification row for your own traceability.
     * @param  string|null  $idempotencyKey  Unique per project; a duplicate key returns the original notification instead of sending again.
     */
    public function send(
        string $to,
        string $subject,
        ?string $text = null,
        ?string $html = null,
        ?string $replyTo = null,
        ?array $metadata = null,
        ?string $idempotencyKey = null,
    ): void {
        if ($html === null && $text === null) {
            throw new InvalidArgumentException('Either $html or $text must be provided.');
        }

        $token = $this->token();
        $url = $this->baseUrl().'/api/v1/email-notifications';

        $payload = array_filter([
            'to' => $to,
            'subject' => $subject,
            'text' => $text,
            'html' => $html,
            'reply_to' => $replyTo,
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
                'Communicator API request failed ('.$response->status().'): '.$response->body()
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
