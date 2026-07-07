<?php

use App\Console\Commands\ExportHarianKeExcel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->redirectGuestsTo(function (Request $request) {
            // API calls should receive JSON 401 instead of redirecting to a missing named login route.
            return $request->expectsJson() ? null : '/';
        });

        $middleware->alias([
            'check.role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->withCommands([
        ExportHarianKeExcel::class,
    ])
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('transaksi:export-harian')->dailyAt('23:59');
        $schedule->command('transaksi:export-mingguan')->weeklyOn(7, '23:59');
    })
    ->create();
