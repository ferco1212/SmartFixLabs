<?php

use Illuminate\Foundation\Application;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = array_values(array_filter(array_map(
            static fn ($proxy): string => trim((string) $proxy),
            explode(',', (string) env('TRUSTED_PROXIES', ''))
        )));

        $middleware->trustProxies(at: $trustedProxies !== [] ? $trustedProxies : '*');

        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'license' => \App\Http\Middleware\CheckLicenseStatus::class,
            'restrict_scheduled' => \App\Http\Middleware\RestrictScheduledUsers::class,
            'track_presence' => \App\Http\Middleware\TrackUserPresence::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        $demoResetEnabled = filter_var((string) env('DEMO_RESET_ENABLED', false), FILTER_VALIDATE_BOOL);

        if (!app()->environment('production') || $demoResetEnabled) {
            $schedule->command('demo:reset')->dailyAt('03:00');
        }
        
        $schedule->command('users:prune-scheduled')->daily();
        $schedule->command('notifications:prune --days=7')->dailyAt('03:30');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
