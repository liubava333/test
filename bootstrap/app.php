<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // 1. Замість пошуку Route [login] повертаємо 401 JSON для API
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Необхідна авторизація (токен відсутній або недійсний).',
                ], 401);
            }
        });

        // 2. Ваш попередній обробник для 403 (Gates / Policies)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $message = $e->getMessage();
                if (empty($message) || $message === 'This action is unauthorized.') {
                    $message = 'У вас немає прав для виконання цієї дії. Зверніться до адміністратора.';
                }

                return response()->json([
                    'message' => $message,
                ], 403);
            }
        });
    })
    ->create();
