<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Repositories\Interfaces\TelegramUserRepositoryInterface::class,
            \App\Repositories\Eloquent\TelegramUserRepository::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\WalletRepositoryInterface::class,
            \App\Repositories\Eloquent\WalletRepository::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\CategoryRepositoryInterface::class,
            \App\Repositories\Eloquent\CategoryRepository::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\ServiceRepositoryInterface::class,
            \App\Repositories\Eloquent\ServiceRepository::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\PaymentRepositoryInterface::class,
            \App\Repositories\Eloquent\PaymentRepository::class
        );

        $this->app->bind(
            \App\Repositories\Interfaces\OrderRepositoryInterface::class,
            \App\Repositories\Eloquent\OrderRepository::class
        );
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
