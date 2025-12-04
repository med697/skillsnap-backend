<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckBanned
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->banned) {
            // Revoke the user's token
            Auth::user()->currentAccessToken()->delete();
            
            return response()->json([
                'message' => 'Account suspended',
                'error' => 'Account banned',
                'ban_reason' => Auth::user()->ban_reason,
                'details' => 'Your account has been suspended by an administrator. Please contact support for more information.'
            ], 403);
        }

        return $next($request);
    }
} 