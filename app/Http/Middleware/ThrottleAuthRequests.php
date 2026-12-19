<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

class ThrottleAuthRequests
{
    public function __construct(private readonly ThrottleRequests $throttleRequests) {}

    /**
     * Apply named rate limiters to Fortify registration and password reset requests.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $limiter = match ($request->route()?->getName()) {
            'register.store' => 'register',
            'password.email' => 'password-reset-request',
            'password.update' => 'password-reset',
            default => null,
        };

        if ($limiter === null) {
            return $next($request);
        }

        return $this->throttleRequests->handle($request, $next, $limiter);
    }
}
