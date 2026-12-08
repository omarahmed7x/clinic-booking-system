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
        // خلف Cloudflare Tunnel أو أي reverse proxy بيفك TLS: لازم نثق في هيدرات الـproxy
        // (X-Forwarded-Proto / X-Forwarded-Host) وإلا لارافيل بيولّد روابط الأصول والفورمات
        // والـredirects بـhttp والمتصفح يحجبها mixed content على صفحة https.
        // cloudflared و nginx بيوصلوا من loopback، فالثقة فيهم مش بتفتح الباب لحد برّه.
        // لو بقيت خلف Cloudflare Proxied DNS (الطلب بييجي من عناوين خارجية) خليها '*'.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
        $middleware->appendToGroup('web', SecurityHeaders::class);
        // تشخيص البطء: أي طلب فوق 1.5 ثانية بيتسجل في storage/logs/laravel.log
        $middleware->append(LogSlowRequests::class);
        // لو غير مسجّل دخول: الإدارة لصفحة دخولها والمرضى لصفحة دخولهم
        $middleware->redirectGuestsTo(fn (Request $r) => $r->is('admin*') ? route('admin.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $r) => $r->is('admin*') ? route('admin.dashboard') : route('account.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
