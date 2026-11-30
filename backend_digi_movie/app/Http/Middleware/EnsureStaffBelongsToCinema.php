<?php

namespace App\Http\Middleware;

use App\Models\Cinema;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffBelongsToCinema
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $user = $request->user();

        // Only check branch access for STAFF.
        // ADMIN can access all branches.
        if (!$user || $user->role !== 'STAFF') {
            return $next($request);
        }

        // Get Cinema from route model binding.
        $cinema = $request->route('cinema');

        if (!$cinema instanceof Cinema) {
            return response()->json([
                'message' => 'Cinema route parameter is required.',
            ], 400);
        }

        // Check whether this Staff is assigned to this Cinema.
        $hasAccess = $user->cinemas()
            ->whereKey($cinema->id)
            ->exists();

        if (!$hasAccess) {
            return response()->json([
                'message' => 'You do not have access to this cinema branch.',
                'code' => 'CINEMA_ACCESS_DENIED',
            ], 403);
        }

        return $next($request);
    }
}