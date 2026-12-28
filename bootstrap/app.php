<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role'             => \App\Http\Middleware\RoleMiddleware::class,
            'company.approved' => \App\Http\Middleware\CompanyApproved::class,
            'telegram.connected' => \App\Http\Middleware\TelegramConnected::class,
            'terms.accepted'   => \App\Http\Middleware\TermsAccepted::class,
            '2fa'              => \App\Http\Middleware\TwoFactorVerified::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\EmulationReadOnly::class,
            \App\Http\Middleware\CountVisit::class,
        ]);

        // Sample records must exist before {lead} and the like are looked up.
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\EmulationReadOnly::class,
        );

        $middleware->validateCsrfTokens(except: [
            'telegram/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
