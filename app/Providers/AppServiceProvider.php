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
        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower(trim((string) $request->input('email')));
            $ip = (string) $request->ip();
            $userKey = ($email !== '' ? $email : 'anonymous') . '|' . $ip;

            return [
                // Tight per-account+IP limit to reduce brute force attempts.
                Limit::perMinute((int) env('LOGIN_RATE_LIMIT_PER_MINUTE', 8))->by($userKey),
                // Coarser per-IP cap to slow distributed account spraying from one source.
                Limit::perMinute((int) env('LOGIN_IP_RATE_LIMIT_PER_MINUTE', 30))->by('login-ip:' . $ip),
            ];
        });
    }
}
