<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isStaff() || ! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Staff access required.',
            ], 403);
        }

        return $next($request);
    }
}
