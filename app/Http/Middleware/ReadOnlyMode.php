<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ReadOnlyMode
{
    /**
     * Block write operations (POST/PUT/PATCH/DELETE) for inactive student accounts.
     * Inactive students can still browse/view their records (read-only mode).
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $user = $request->user();

        if ($user && $user->role === 'student' && $user->status === 'inactive') {
            // Block any state-changing HTTP methods
            if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'error' => 'Your account has been deactivated. You are in view-only mode.',
                    ], 403);
                }

                return redirect()->back()->with('warning',
                    'Your OJT batch has ended. Your account is in view-only mode — no changes can be made.'
                );
            }
        }

        return $next($request);
    }
}

