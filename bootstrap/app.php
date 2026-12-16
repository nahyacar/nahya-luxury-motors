<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureAdminWeb;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\SetAuditContext;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->api(prepend: [
            SetLocale::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'admin.web' => EnsureAdminWeb::class,
            'super.admin' => EnsureSuperAdmin::class,
            'audit.context' => SetAuditContext::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            $message = __('ui.flash.session_expired');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 419);
            }

            $redirect = $request->is('login')
                ? redirect()->route('login')
                : redirect()->back();

            return $redirect
                ->withInput($request->except(['password', '_token']))
                ->with('error', $message);
        });
    })->create();
