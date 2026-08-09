<?php

namespace Julura\LaravelCommunicator\Tests\Fixtures;

use Illuminate\Notifications\Notifiable;

class NotifiableStub
{
    use Notifiable;

    public function __construct(
        public string $email,
        public int $id = 1,
        public ?string $phone = null,
    ) {}

    public function getEmailForPasswordReset(): string
    {
        return $this->email;
    }

    public function getEmailForVerification(): string
    {
        return $this->email;
    }

    public function getKey(): int
    {
        return $this->id;
    }
}
