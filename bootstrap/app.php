<?php

use App\Http\Middleware\EnsureOwner;
use App\Http\Middleware\EnsurePatient;
use App\Http\Middleware\EnsurePrescriptions;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\LogSlowRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'staff' => EnsureStaff::class,
            'owner' => EnsureOwner::class,
            'role' => EnsureRole::class,
            'patient' => EnsurePatient::class,
            'prescriptions' => EnsurePrescriptions::class,
        ]);
        // Behind Cloudflare Tunnel or any reverse proxy that terminates TLS, the proxy headers have to be trusted
        // (X-Forwarded-Proto / X-Forwarded-Host). Otherwise Laravel builds asset, form
        // and redirect URLs over http and the browser blocks them as mixed content on an https page.
        // cloudflared and nginx connect from loopback, so trusting them does not open the door to anyone outside.
        // Behind Cloudflare proxied DNS (requests arrive from external addresses) change it to '*'.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
        $middleware->appendToGroup('web', SecurityHeaders::class);
        // Slow-request diagnostics: any request over 1.5 seconds is written to storage/logs/laravel.log
        $middleware->append(LogSlowRequests::class);
        // When signed out: staff go to the staff login and patients to the patient login
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is('admin*') ? route('admin.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $r) => $r->is('admin*') ? route('admin.dashboard') : route('account.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
