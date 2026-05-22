<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Define high-performance Rate Limiter for secure Telegram webhook requests (120 requests per minute max)
        RateLimiter::for('telegram-webhook', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip() ?: 'global');
        });
    }
}
