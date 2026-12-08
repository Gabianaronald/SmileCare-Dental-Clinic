<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Check whether the user is logged in
        if (!$request->session()->has('user_id')) {
            return redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
