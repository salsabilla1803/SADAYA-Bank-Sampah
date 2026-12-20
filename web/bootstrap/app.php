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
        $middleware->prepend(\App\Http\Middleware\SadayaRequestTrace::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $r) {
            $status = $e->getStatusCode();
            if (!$r->expectsJson() && $r->routeIs('login.submit','register.submit') && in_array($status, [419,429], true)) {
                return response()->view('sadaya.request-error', [
                    'status' => $status,
                    'target' => $r->routeIs('register.submit') ? 'register' : 'login',
                ], $status, $e->getHeaders());
            }
            return null;
        });
    })->create();
