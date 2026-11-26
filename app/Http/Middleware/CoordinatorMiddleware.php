<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CoordinatorMiddleware
{
    /**
     * Handle incoming request for coordinator workflows.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && in_array(auth()->user()->role, ['coordinator', 'supervisor', 'admin'])) {
            if (auth()->user()->role === 'supervisor') {
                auth()->user()->update(['role' => 'coordinator']);
            }
            return $next($request);
        }

        abort(403, 'Unauthorized access. Only coordinators can access this area.');
    }
}
