<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SignatureController extends Controller
{
    /**
     * Initialize signature token for user
     * POST /api/signature/init
     */
    public function init(Request $request)
    {
        $user = Auth::user();
        
        // Generate unique signature token if not exists
        if (!$user->signature_token) {
            $user->update([
                'signature_token' => Str::uuid()->toString()
            ]);
        }
        
        return response()->json([
            'message' => 'Signature token initialized',
            'signature_token' => $user->signature_token,
            'user_id' => $user->id
        ], 200);
    }
    
    /**
     * Get user's signature token
     * GET /api/signature/token
     */
    public function getToken(Request $request)
    {
        $user = Auth::user();
        
        return response()->json([
            'signature_token' => $user->signature_token,
            'has_token' => !is_null($user->signature_token)
        ], 200);
    }
}
