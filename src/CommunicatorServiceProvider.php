<?php

namespace Julura\LaravelCommunicator;

use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;
use Julura\LaravelCommunicator\Notifications\Channels\CommunicatorChannel;
use Julura\LaravelCommunicator\Notifications\Channels\CommunicatorSmsChannel;

class CommunicatorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/communicator.php', 'communicator');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/communicator.php' => config_path('communicator.php'),
            ], 'communicator-config');
        }

        Notification::extend('communicator', fn ($app) => $app->make(CommunicatorChannel::class));
        Notification::extend('communicator-sms', fn ($app) => $app->make(CommunicatorSmsChannel::class));
    }
}
