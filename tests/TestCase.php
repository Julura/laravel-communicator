<?php

namespace Julura\LaravelCommunicator\Tests;

use Illuminate\Support\Facades\Route;
use Julura\LaravelCommunicator\CommunicatorServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            CommunicatorServiceProvider::class,
        ];
    }

    /**
     * Generate a random app key per test run instead of committing a static
     * one to phpunit.xml (Testbench needs some key to boot, but there's no
     * reason it should be a fixed value sitting in source control).
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    }

    /**
     * Stand-in for the named routes Laravel's auth scaffolding normally
     * provides, since ResetPassword/VerifyEmail build their URLs from them.
     */
    protected function defineRoutes($router): void
    {
        Route::get('/reset-password/{token}', fn () => '')->name('password.reset');
        Route::get('/verify-email/{id}/{hash}', fn () => '')->name('verification.verify');
    }
}
