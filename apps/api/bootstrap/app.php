<?php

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
    ->withMiddleware(function (Middleware $middleware): void {
        // Le tableau de bord appelle l'API depuis la même origine (app.tabibpro.localhost/api) : session par cookie.
        $middleware->statefulApi();
        // Derrière nginx : l'IP réelle du visiteur vient de X-Forwarded-For (limites de débit, audit).
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'cabinet' => \App\Http\Middleware\SetCurrentCabinet::class,
            'platform' => \App\Http\Middleware\EnsurePlatformAdmin::class,
            'two-factor' => \App\Http\Middleware\RequireTwoFactor::class,
            'site' => \App\Http\Middleware\ResolveSite::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        ]);
        // Le cabinet courant doit être connu AVANT la liaison des modèles de route ({patient}, {appointment}),
        // sinon le filtre d'isolation par cabinet renvoie 404.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\SetCurrentCabinet::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
