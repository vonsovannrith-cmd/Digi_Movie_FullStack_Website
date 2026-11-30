<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if (
            $user &&
            $user->role === 'STAFF' &&
            $user->must_change_password
        ) {
            return response()->json([
                'message' => 'You must change your temporary password before accessing this resource.',
                'code' => 'PASSWORD_CHANGE_REQUIRED',
                'change_password_endpoint' => '/api/staff/change-password',
            ], 403);
        }

        return $next($request);
    }
}
