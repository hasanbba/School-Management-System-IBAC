<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLoginIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->isLoginDisabled()) {
            $user->tokens()->delete();

            return response()->json(['message' => 'This account has been disabled. Please contact the school office.'], 403);
        }

        return $next($request);
    }
}
