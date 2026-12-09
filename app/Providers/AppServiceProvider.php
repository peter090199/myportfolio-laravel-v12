<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // ---- Rate limiters -------------------------------------------------
        // Admin login: 5 attempts/minute per email+IP, 20/minute per IP.
        RateLimiter::for('admin-login', fn (Request $request) => [
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')) . '|' . $request->ip()),
            Limit::perMinute(20)->by('login-ip|' . $request->ip()),
        ]);
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));
        RateLimiter::for('public-api', fn (Request $request) => Limit::perMinute(180)->by($request->ip()));
        RateLimiter::for('contact', fn (Request $request) => [
            Limit::perMinute(3)->by('contact|' . $request->ip()),
            Limit::perDay(20)->by('contact-day|' . $request->ip()),
        ]);
        RateLimiter::for('askpeds', fn (Request $request) => Limit::perMinute(30)->by('askpeds|' . $request->ip()));
        RateLimiter::for('admin-api', fn (Request $request) => Limit::perMinute(300)->by('admin|' . ($request->user()?->id ?: $request->ip())));
    }
}
