<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WorkAgreement;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AgreementAdminController extends Controller
{
    // List all agreements
    public function listAgreements(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'ADMIN') {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $agreements = \App\Models\WorkAgreement::with(['client', 'worker'])->orderBy('created_at', 'desc')->get();
        return response()->json(['data' => $agreements]);
    }

    // List all disputes
    public function listDisputes(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'ADMIN') {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $agreements = \App\Models\WorkAgreement::with(['client', 'worker'])->where('status', 'disputed')->orderBy('created_at', 'desc')->get();
        return response()->json(['data' => $agreements]);
    }

    // Ban a user
    public function banUser($userId, Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'ADMIN') {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $target = \App\Models\User::findOrFail($userId);
        $target->banned = true;
        $target->ban_reason = $request->input('reason', 'Banned by admin');
        $target->save();
        return response()->json(['message' => 'User banned.', 'data' => ['id' => $target->id, 'banned' => $target->banned, 'ban_reason' => $target->ban_reason]]);
    }

    // Trust flag a user
    public function trustFlagUser($userId, Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'ADMIN') {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $target = \App\Models\User::findOrFail($userId);
        $target->trust_flag = true;
        $target->save();
        return response()->json(['message' => 'User trust-flagged.', 'data' => ['id' => $target->id, 'trust_flag' => $target->trust_flag]]);
    }

    // Verification queue (already in VerificationController, but stub here for admin dashboard integration)
    public function verificationQueue(Request $request)
    {
        // ...
    }
} 