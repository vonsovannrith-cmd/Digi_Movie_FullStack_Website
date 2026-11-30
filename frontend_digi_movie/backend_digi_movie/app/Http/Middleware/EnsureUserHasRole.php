<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{

    public function handle(Request $request, Closure $next, string ...$role): Response
    {
        // Get authenticate user
        $user = $request->user();

        // Check whether the accoun is active or not
        if (!$user || $user->status !== 'ACTIVE') {
            return response()->json(
                [
                    'message' => 'Your account is not active. Please contact support.',
                ], 403
            );
        }

        // Normalize allowed role
        $allowedRoles = array_map('strtoupper', $role);

        // Check whether user's role is allowed
        if (!in_array($user->role, $allowedRoles, true)) {
            return response()->json([
                'message' => 'You are not authorized to access this resource.',
            ], 403);
        }

        // Continue to the next middleware or controller
        return $next($request); 
    }
}
