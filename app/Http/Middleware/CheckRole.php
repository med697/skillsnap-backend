<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role, string ...$additionalRoles): Response
    {
        if (!Auth::check()) {
            return response()->json([
                'message' => 'Unauthenticated. Please login first.',
                'error' => 'Authentication required'
            ], 401);
        }

        $user = Auth::user();
        $allowedRoles = array_merge([$role], $additionalRoles);

        if (!$user->hasAnyRole($allowedRoles)) {
            return response()->json([
                'message' => 'Access denied. Insufficient permissions.',
                'error' => 'Insufficient permissions',
                'required_roles' => $allowedRoles,
                'user_role' => $user->role
            ], 403);
        }

        return $next($request);
    }
} 