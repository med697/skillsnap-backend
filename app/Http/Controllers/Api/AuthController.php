<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::defaults()],
            'city' => 'nullable|string|max:255',
            'role' => 'required|in:CLIENT,TRAVAILLEUR',
            'main_skill' => 'nullable|string|max:255',
            'quality_score' => 'nullable|numeric|min:0|max:5',
            'quality_feedback' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'city' => $request->city,
            'role' => $request->role,
            'main_skill' => $request->main_skill,
            'quality_score' => $request->quality_score ?? 0,
            'quality_feedback' => $request->quality_feedback,
        ]);

        $token = $user->createToken('auth_token', [
            'user_id' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
            'expires_at' => now()->addDays(7)->toISOString(),
        ])->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user->getAuthData(),
            'token' => $token,
            'token_type' => 'Bearer',
            'token_info' => [
                'expires_at' => now()->addDays(7)->toISOString(),
                'expires_in_days' => 7,
                'created_at' => now()->toISOString()
            ]
        ], 201);
    }

    /**
     * Login user
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // First check if user exists and is banned
        $user = User::where('email', $request->email)->first();
        
        if (!$user) {
            return response()->json([
                'message' => 'Invalid credentials',
                'error' => 'Authentication failed'
            ], 401);
        }

        // Check if user is banned
        if ($user->banned) {
            return response()->json([
                'message' => 'Account suspended',
                'error' => 'Account banned',
                'ban_reason' => $user->ban_reason,
                'details' => 'Your account has been suspended by an administrator. Please contact support for more information.'
            ], 403);
        }

        // Attempt authentication
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Invalid credentials',
                'error' => 'Authentication failed'
            ], 401);
        }

        $token = $user->createToken('auth_token', [
            'user_id' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
            'expires_at' => now()->addDays(7)->toISOString(),
        ])->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user->getAuthData(),
            'token' => $token,
            'token_type' => 'Bearer',
            'token_info' => [
                'expires_at' => now()->addDays(7)->toISOString(),
                'expires_in_days' => 7,
                'created_at' => now()->toISOString()
            ]
        ], 200);
    }

    /**
     * Logout user (revoke token)
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Successfully logged out'
        ], 200);
    }

    /**
     * Get authenticated user profile
     */
    public function profile(Request $request)
    {
        return response()->json([
            'user' => $request->user()->getAuthData()
        ], 200);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'city' => 'nullable|string|max:255',
            'main_skill' => 'nullable|string|max:255',
            'quality_feedback' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user->update($request->only(['name', 'city', 'main_skill', 'quality_feedback']));

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user->getAuthData()
        ], 200);
    }

    /**
     * Change password
     */
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect',
                'error' => 'Invalid current password'
            ], 400);
        }

        $user->update([
            'password' => Hash::make($request->password)
        ]);

        return response()->json([
            'message' => 'Password changed successfully'
        ], 200);
    }

    /**
     * Check token status
     */
    public function tokenStatus(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        
        return response()->json([
            'token_valid' => true,
            'user' => $request->user()->getAuthData(),
            'token_info' => [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => $token->abilities,
                'last_used_at' => $token->last_used_at,
                'expires_at' => $token->expires_at,
                'created_at' => $token->created_at,
                'days_until_expiry' => $token->expires_at ? now()->diffInDays($token->expires_at, false) : null,
            ]
        ], 200);
    }

    /**
     * Refresh token
     */
    public function refresh(Request $request)
    {
        $user = $request->user();
        
        // Revoke current token
        $user->currentAccessToken()->delete();
        
        // Create new token
        $token = $user->createToken('auth_token', [
            'user_id' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
            'expires_at' => now()->addDays(7)->toISOString(),
        ])->plainTextToken;

        return response()->json([
            'message' => 'Token refreshed successfully',
            'user' => $user->getAuthData(),
            'token' => $token,
            'token_type' => 'Bearer',
            'token_info' => [
                'expires_at' => now()->addDays(7)->toISOString(),
                'expires_in_days' => 7,
                'created_at' => now()->toISOString()
            ]
        ], 200);
    }
} 