<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorConfirmed
{
    public const SESSION_KEY = 'two_factor_confirmed_user';

    /**
     * A correct password alone opens nothing for an account with two-step sign in, and staff must set it up first.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->hasTwoFactorEnabled()) {
            $isConfirmed = $request->session()->get(self::SESSION_KEY) === $user->id;

            return $isConfirmed || $request->routeIs('two-factor.challenge', 'two-factor.verify', 'logout')
                ? $next($request)
                : $this->sendTo($request, 'two-factor.challenge', 'Enter your sign in code to continue.');
        }

        if ($user->mustUseTwoFactor() && ! $request->routeIs('two-factor.show', 'two-factor.enable', 'logout')) {
            return $this->sendTo($request, 'two-factor.show', 'Set up two-step sign in to continue.');
        }

        return $next($request);
    }

    private function sendTo(Request $request, string $route, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return $request->isMethod('GET') ? redirect()->guest(route($route)) : redirect()->route($route);
    }
}
