<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        // Check authenticated user and active account
        if (!$user || $user->status !== 'ACTIVE') {
            return response()->json([
                'message' => 'Your account is not active.',
            ], 403);
        }

        // Only Super Admin can continue
        if (!$user->isSuperAdmin()) {
            return response()->json([
                'message' => 'Super Admin permission is required.',
            ], 403);
        }

        return $next($request);
    }
}
