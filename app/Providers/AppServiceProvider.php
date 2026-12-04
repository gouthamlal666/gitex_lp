<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Lead form: 6 a minute and 30 a day per IP
        RateLimiter::for('leads', fn (Request $request) => [
            Limit::perMinute(6)->by($request->ip()),
            Limit::perDay(30)->by($request->ip()),
        ]);
    }
}
