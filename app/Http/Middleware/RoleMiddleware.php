<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string $role
    ): Response {

        // Check the user's role
        if ($request->session()->get('user_role') !== $role) {
            abort(403, 'Unauthorized Access.');
        }

        return $next($request);
    }
}
