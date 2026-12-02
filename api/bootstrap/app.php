<?php

use App\Http\Middleware\EnsureFeature;
use App\Http\Middleware\EnsureRole;
use App\Support\ApiErrorMessages;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'feature' => EnsureFeature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $wantsJson = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($wantsJson);

        $exceptions->render(function (ValidationException $exception, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            $locale = ApiErrorMessages::locale($request);
            $original = $exception->getMessage();
            $isGeneric = str_contains($original, 'The given data was invalid.')
                || str_contains($original, 'field is required.')
                || str_contains($original, '(and ');

            $message = $isGeneric
                ? ApiErrorMessages::for($request, 'validation_error')
                : ApiErrorMessages::translate($original, $locale);

            return response()->json([
                'error_code' => 'validation_error',
                'message' => $message,
                'errors' => ApiErrorMessages::translateErrors($exception->errors(), $locale),
            ], $exception->status ?: 422);
        });

        $exceptions->render(function (HttpException $exception, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            $status = $exception->getStatusCode();
            $errorCode = match ($status) {
                401 => 'unauthorized',
                403 => 'forbidden',
                404 => 'not_found',
                405 => 'method_not_allowed',
                429 => 'rate_limited',
                default => 'http_error',
            };

            $message = $exception->getMessage();
            if ($message === '' || str_contains($message, 'could not be found')) {
                $message = ApiErrorMessages::for($request, $errorCode);
            }

            return response()->json([
                'error_code' => $errorCode,
                'message' => $message,
            ], $status);
        });
    })->create();
