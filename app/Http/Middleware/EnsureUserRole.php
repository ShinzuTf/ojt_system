<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, ...$roles): mixed
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Admins bypass all role restrictions
        if ($user->role === 'admin') {
            return $next($request);
        }

        // Normalize legacy 'supervisor' role to 'coordinator' automatically
        if ($user->role === 'supervisor') {
            $user->update(['role' => 'coordinator']);
            $user->role = 'coordinator';
        }

        if (! in_array($user->role, $roles)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return $next($request);
    }
}
