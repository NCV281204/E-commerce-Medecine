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
    ->withMiddleware(function (Middleware $middleware) {
        // Add Inertia middleware
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Register custom middleware aliases
        $middleware->alias([
            'role'                  => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'            => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission'    => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'customer'              => \App\Http\Middleware\EnsureUserIsCustomer::class,
            'admin'                 => \App\Http\Middleware\RedirectIfNotAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Handle Spatie Permission UnauthorizedException (403 errors) with a popup instead of full page
        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e, $request) {
            // If it's an Inertia request (dashboard or any Inertia page)
            if ($request->header('X-Inertia') || $request->expectsJson()) {
                return back()->with('error', 'You don\'t have permission to access this page.');
            }
            
            // For non-Inertia requests, return 403
            return response()->view('errors.403', [], 403);
        });
        
        // Handle authorization exceptions (403 errors) with a popup instead of full page
        $exceptions->render(function (\Illuminate\Auth\AuthorizationException $e, $request) {
            // If it's an Inertia request (dashboard or any Inertia page)
            if ($request->header('X-Inertia') || $request->expectsJson()) {
                return back()->with('error', 'You don\'t have permission to access this page.');
            }
            
            // For non-Inertia requests, return 403
            return response()->view('errors.403', [], 403);
        });
        
        // Handle validation exceptions for AJAX/Inertia requests
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, $request) {
            if ($request->header('X-Inertia') || $request->expectsJson()) {
                return back()->withErrors($e->errors());
            }
        });
    })->create();
