<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\UserAccess;
use App\Support\RoleRedirect;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// The default "guest" middleware redirect looks for a route literally named
// "dashboard" or "home" — this app has neither (routes are namespaced per
// role, e.g. "gc.dashboard", "architect.home"), so without this it fell
// back to redirecting to "/", which just rendered the login page again.
RedirectIfAuthenticated::redirectUsing(fn ($request) => RoleRedirect::dashboardUrl(auth()->user()));

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureUserIsActive::class]);
        $middleware->alias([
            'user-access' => UserAccess::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role'       => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
