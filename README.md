# Laravel Communicator

A Laravel notification channel for **Communicator** (the internal `sndng.co.za` email/SMS microservice), plus drop-in replacements for Laravel's built-in password-reset and email-verification notifications so they can be routed through Communicator instead of always going out over SMTP.

- Ship any notification via Communicator by adding a `toCommunicator()` (email) or `toCommunicatorSms()` (SMS) method and listing `'communicator'` / `'communicator-sms'` in `via()` — exactly like Laravel's own `'mail'`/`'database'` channels.
- Swap Laravel's built-in `ResetPassword` / `VerifyEmail` notifications for Communicator-aware versions with a one-line trait on your `User` model.
- Falls back to normal Laravel channels (e.g. `mail`) automatically when Communicator is disabled, so it's safe to install everywhere and toggle per-environment.

## Requirements

- PHP 8.2+
- Laravel 11 or 12

## Installation

### 1. Require the package

While this package is still private (not yet on Packagist), add it as a **path** or **VCS** repository in the consuming app's `composer.json`.

**Local development (path repository)** — points at a sibling checkout on disk, so changes to the package are picked up immediately without re-publishing:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../communicator-package",
            "options": { "symlink": true }
        }
    ],
    "require": {
        "julura/laravel-communicator": "@dev"
    }
}
```

**Once pushed to a git host** (GitHub, private GitLab, etc.), switch to a VCS repository instead so version constraints work normally:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/julura/laravel-communicator"
        }
    ],
    "require": {
        "julura/laravel-communicator": "^1.0"
    }
}
```

Then:

```bash
composer require julura/laravel-communicator
```

The service provider (`Julura\LaravelCommunicator\CommunicatorServiceProvider`) is auto-discovered — no manual registration needed.

### 2. Configure environment variables

```dotenv
COMMUNICATOR_ENABLED=true
COMMUNICATOR_URL=https://sndng.co.za
COMMUNICATOR_API_TOKEN=your-project-bearer-token

# Optional
COMMUNICATOR_TIMEOUT=30
COMMUNICATOR_SMS_SENDER_ID=YourBrand
```

`COMMUNICATOR_API_TOKEN` is the Bearer token for a **Project** created in the Communicator app (`php artisan communicator:create-project "Your app name"`).

`COMMUNICATOR_ENABLED` is the master switch. When `false` (the default), notifications built with this package fall back to Laravel's normal channels — nothing changes behaviourally until you explicitly turn it on, which makes it safe to install ahead of time and flip on per-environment (e.g. on in production, off locally so you don't burn real sends in development).

### 3. (Optional) Publish the config file

Only needed if you want to change defaults beyond what env vars allow:

```bash
php artisan vendor:publish --tag=communicator-config
```

## Usage

### A. Route your own notifications through Communicator

Add a `communicator` (email) and/or `communicator-sms` entry to `via()`, and implement the matching `toCommunicator()` / `toCommunicatorSms()` method:

```php
use Illuminate\Notifications\Notification;

class OrderShippedNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return config('communicator.enabled') ? ['communicator'] : ['mail'];
    }

    public function toCommunicator(object $notifiable): array
    {
        return [
            // 'to' is optional — defaults to $notifiable->routeNotificationFor('mail', $this)
            'subject' => 'Your order has shipped',
            'text' => "Order #{$this->order->id} is on its way.",
            // 'html' => '<p>...</p>',      // use html and/or text
            // 'reply_to' => 'support@example.com',
            // 'metadata' => ['order_id' => $this->order->id],   // stored on the Communicator row for traceability
            // 'idempotency_key' => "order-{$this->order->id}-shipped", // duplicates are no-ops, not resends
        ];
    }
}
```

```php
use Illuminate\Notifications\Notification;

class OtpCodeNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['communicator-sms'];
    }

    public function toCommunicatorSms(object $notifiable): array
    {
        return [
            // 'to' is optional — defaults to $notifiable->phone
            'message' => "Your verification code is {$this->code}",
            // 'sender_id' => 'YourBrand',       // defaults to COMMUNICATOR_SMS_SENDER_ID
            // 'metadata' => [...],
            // 'idempotency_key' => "otp-{$this->code}",
        ];
    }
}
```

Send it exactly as you would any other notification:

```php
$user->notify(new OrderShippedNotification($order));
Notification::send($admins, new OtpCodeNotification($code));
```

### B. Route password reset / email verification through Communicator

Add the trait to your `User` model (alongside the usual `Notifiable`):

```php
use Illuminate\Notifications\Notifiable;
use Julura\LaravelCommunicator\Concerns\SendsAuthNotificationsViaCommunicator;

class User extends Authenticatable
{
    use Notifiable;
    use SendsAuthNotificationsViaCommunicator;
}
```

That's it. `Password::sendResetLink(...)` and email-verification links now go through Communicator whenever `COMMUNICATOR_ENABLED=true`, and through Laravel's normal `mail` channel otherwise — no other code changes required. The trait works by overriding the two extension points Laravel's own auth contracts already expose for this purpose (`sendPasswordResetNotification()` and `sendEmailVerificationNotification()`), so it plays nicely with anything else that also touches those methods.

If you need the notifications directly (e.g. to resend manually), they're just regular notification classes:

```php
use Julura\LaravelCommunicator\Notifications\CommunicatorResetPasswordNotification;
use Julura\LaravelCommunicator\Notifications\CommunicatorVerifyEmailNotification;

$user->notify(new CommunicatorResetPasswordNotification($token));
$user->notify(new CommunicatorVerifyEmailNotification());
```

### C. Call the HTTP clients directly

For one-off sends outside the notification system:

```php
use Julura\LaravelCommunicator\Services\CommunicatorEmailClient;
use Julura\LaravelCommunicator\Services\CommunicatorSmsClient;

app(CommunicatorEmailClient::class)->send(
    to: 'someone@example.com',
    subject: 'Hello',
    text: 'Plain text body',
);

app(CommunicatorSmsClient::class)->send(
    to: '+27821234567',
    message: 'Your code is 4242',
);
```

Both throw `InvalidArgumentException` if `COMMUNICATOR_API_TOKEN` isn't set, and `RuntimeException` if the Communicator API returns a failed HTTP status.

## Testing your own notifications

Use Laravel's normal `Http::fake()` / `Notification::fake()` — nothing package-specific is needed:

```php
use Illuminate\Support\Facades\Http;

it('emails the customer via communicator', function () {
    config(['communicator.enabled' => true]);
    Http::fake(['*/api/v1/email-notifications' => Http::response(['ok' => true], 200)]);

    $user->notify(new OrderShippedNotification($order));

    Http::assertSent(fn ($request) => $request['subject'] === 'Your order has shipped');
});
```

## How it fits together

| Piece | Purpose |
|---|---|
| `CommunicatorServiceProvider` | Merges config, registers the `communicator` and `communicator-sms` notification channels. |
| `Services\CommunicatorEmailClient` / `CommunicatorSmsClient` | Thin HTTP clients for `POST /api/v1/email-notifications` and `POST /api/v1/sms-notifications`. |
| `Notifications\Channels\CommunicatorChannel` / `CommunicatorSmsChannel` | The actual Laravel notification channels — read `toCommunicator()` / `toCommunicatorSms()` off the notification and call the matching client. |
| `Notifications\CommunicatorResetPasswordNotification` / `CommunicatorVerifyEmailNotification` | Drop-in subclasses of Laravel's built-in auth notifications, switching channel based on `communicator.enabled`. |
| `Concerns\SendsAuthNotificationsViaCommunicator` | One-line `User` model trait wiring the two notifications above into Laravel's password-reset/verification flow. |

## License

MIT.
