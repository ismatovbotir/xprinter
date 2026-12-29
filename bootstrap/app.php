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

        // Links in e-mails (password reset) are built from the address of the request: accept only our own.
        $middleware->trustHosts(at: fn () => array_map(
            fn (string $host) => '^'.preg_quote($host).'$', config('app.trusted_hosts')
        ));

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
        // Error pages in the visitor's language; the page itself is Laravel's usual one.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
            if ($request->hasSession()) {
                \App\Http\Middleware\SetLocale::apply();
            }
        });
    })->create();
