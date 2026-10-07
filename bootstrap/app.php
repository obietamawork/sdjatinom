<?php

use App\Http\Middleware\EnforceHttps;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([
            EnforceHttps::class,
            SecurityHeaders::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['tracking_token']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'chatbot/*'),
        );

        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $message = 'Ukuran unggahan terlalu besar. Maksimum gambar adalah 2 MB.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            if ($request->hasSession()) {
                return redirect()->back()->with('error', $message);
            }

            return response($message, 413);
        });
    })->create();

$app->usePublicPath(dirname(__DIR__).'/public_html');

return $app;
