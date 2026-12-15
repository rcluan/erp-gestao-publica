<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Rotas não-Filament protegidas por "auth" (ex.: download de exportação) usam o login do painel.
        $middleware->redirectGuestsTo(fn () => tenancy()->initialized ? '/app/login' : '/admin/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Domínio sem órgão cadastrado → 404 (não é erro da aplicação).
        $exceptions->map(
            TenantCouldNotBeIdentifiedOnDomainException::class,
            fn ($e) => new NotFoundHttpException('Órgão não encontrado.', $e),
        );
    })->create();
