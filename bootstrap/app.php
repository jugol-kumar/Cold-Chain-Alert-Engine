<?php

use App\Http\Middleware\ResolvedTenantMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Middleware\SubstituteBindings;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: ResolvedTenantMiddleware::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') || $e instanceof HttpResponseException) {
                return null;
            }

            $status = match (true) {
                $e instanceof ValidationException => $e->status,
                $e instanceof AuthenticationException => 401,
                $e instanceof HttpExceptionInterface => $e->getStatusCode(),
                default => 500,
            };

            [$code, $message] = match ($status) {
                400 => ['bad_request', 'Bad request.'],
                401 => ['unauthenticated', 'Authentication is required.'],
                403 => ['forbidden', 'You are not allowed to perform this action.'],
                404 => ['not_found', 'Resource not found.'],
                405 => ['method_not_allowed', 'This HTTP method is not allowed.'],
                409 => ['conflict', 'This resource cannot be changed because it still has related data.'],
                422 => ['validation_failed', 'The given data is invalid.'],
                429 => ['too_many_requests', 'Too many requests. Please try again later.'],
                503 => ['service_unavailable', 'Service is temporarily unavailable.'],
                default => $status >= 500
                    ? ['server_error', 'Something went wrong.']
                    : ['request_failed', 'The request could not be processed.'],
            };

            $error = ['code' => $code, 'message' => $message];

            if ($e instanceof ValidationException) {
                $error['details'] = $e->errors();
            }

            $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

            return response()->json(['error' => $error], $status, $headers);
        });
    })->create();
