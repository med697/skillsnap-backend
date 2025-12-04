<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class VerificationController extends Controller
{
    // User submits verification (CIN + face photo)
    public function submit(Request $request)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'cin_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240', // 10MB max
            'face_photo' => 'required|file|mimes:jpg,jpeg,png|max:5120', // 5MB max
            'hourly_rate' => 'nullable|numeric|min:0|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = Auth::user();

        // Check if user is already verified or has pending verification
        if ($user->verification_status === 'approved') {
            return response()->json([
                'message' => 'User is already verified'
            ], 400);
        }

        if ($user->verification_status === 'pending') {
            return response()->json([
                'message' => 'Verification already pending'
            ], 400);
        }

        // Upload CIN document
        $cinPath = $request->file('cin_document')->store('verification/cin', 'public');
        
        // Upload face photo
        $facePhotoPath = $request->file('face_photo')->store('verification/face_photos', 'public');

        // Ensure files are accessible via symlink (Windows workaround)
        $cinFullPath = Storage::disk('public')->path($cinPath);
        $cinSymlinkPath = public_path('storage/' . $cinPath);
        if (file_exists($cinFullPath) && !file_exists($cinSymlinkPath)) {
            $symlinkDir = dirname($cinSymlinkPath);
            if (!is_dir($symlinkDir)) {
                mkdir($symlinkDir, 0755, true);
            }
            copy($cinFullPath, $cinSymlinkPath);
        }

        $facePhotoFullPath = Storage::disk('public')->path($facePhotoPath);
        $facePhotoSymlinkPath = public_path('storage/' . $facePhotoPath);
        if (file_exists($facePhotoFullPath) && !file_exists($facePhotoSymlinkPath)) {
            $symlinkDir = dirname($facePhotoSymlinkPath);
            if (!is_dir($symlinkDir)) {
                mkdir($symlinkDir, 0755, true);
            }
            copy($facePhotoFullPath, $facePhotoSymlinkPath);
        }

        // Update user verification status
        $updateData = [
            'verification_status' => 'pending',
            'cin_document_url' => Storage::url($cinPath),
            'face_photo_url' => Storage::url($facePhotoPath),
        ];
        
        // Only update hourly_rate if provided (for TRAVAILLEUR users)
        if ($request->has('hourly_rate') && $request->hourly_rate !== null) {
            $updateData['hourly_rate'] = $request->hourly_rate;
        }
        
        $user->update($updateData);

        // Refresh user to get updated values
        $user->refresh();

        return response()->json([
            'message' => 'Verification submitted successfully',
            'data' => [
                'verification_status' => $user->verification_status,
                'cin_document_url' => $user->cin_document_url,
                'face_photo_url' => $user->face_photo_url,
                'hourly_rate' => $user->hourly_rate,
            ]
        ], 201);
    }

    // Admin: approve verification
    public function approve($userId, Request $request)
    {
        $user = User::findOrFail($userId);
        if ($user->verification_status !== 'pending') {
            return response()->json([
                'message' => 'User is not pending verification.'
            ], 400);
        }
        $user->update([
            'verification_status' => 'approved',
            'verified_at' => now(),
            'verification_note' => null,
        ]);
        return response()->json([
            'message' => 'User verification approved.',
            'data' => [
                'verification_status' => $user->verification_status,
                'verified_at' => $user->verified_at,
            ]
        ]);
    }

    // Admin: reject verification
    public function reject($userId, Request $request)
    {
        $request->validate([
            'note' => 'required|string|max:1000',
        ]);
        $user = User::findOrFail($userId);
        if ($user->verification_status !== 'pending') {
            return response()->json([
                'message' => 'User is not pending verification.'
            ], 400);
        }
        $user->update([
            'verification_status' => 'rejected',
            'verification_note' => $request->note,
            'cin_document_url' => null,
            'face_photo_url' => null,
            'verified_at' => null,
        ]);
        return response()->json([
            'message' => 'User verification rejected.',
            'data' => [
                'verification_status' => $user->verification_status,
                'verification_note' => $user->verification_note,
            ]
        ]);
    }

    // User retries verification after rejection
    public function retry(Request $request)
    {
        $user = Auth::user();
        if ($user->verification_status !== 'rejected') {
            return response()->json([
                'message' => 'You can only retry after rejection.'
            ], 400);
        }

        // Validate the request (same as submit)
        $validator = Validator::make($request->all(), [
            'cin_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240', // 10MB max
            'face_photo' => 'required|file|mimes:jpg,jpeg,png|max:5120', // 5MB max
            'hourly_rate' => 'nullable|numeric|min:0|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Delete old files if they exist
        if ($user->cin_document_url && !preg_match('/^https?:\/\//', $user->cin_document_url)) {
            $oldCinPath = str_replace('/storage/', '', $user->cin_document_url);
            Storage::disk('public')->delete($oldCinPath);
        }
        if ($user->face_photo_url && !preg_match('/^https?:\/\//', $user->face_photo_url)) {
            $oldFacePhotoPath = str_replace('/storage/', '', $user->face_photo_url);
            Storage::disk('public')->delete($oldFacePhotoPath);
        }

        // Upload new CIN document
        $cinPath = $request->file('cin_document')->store('verification/cin', 'public');
        
        // Upload new face photo
        $facePhotoPath = $request->file('face_photo')->store('verification/face_photos', 'public');

        // Ensure files are accessible via symlink (Windows workaround)
        $cinFullPath = Storage::disk('public')->path($cinPath);
        $cinSymlinkPath = public_path('storage/' . $cinPath);
        if (file_exists($cinFullPath) && !file_exists($cinSymlinkPath)) {
            $symlinkDir = dirname($cinSymlinkPath);
            if (!is_dir($symlinkDir)) {
                mkdir($symlinkDir, 0755, true);
            }
            copy($cinFullPath, $cinSymlinkPath);
        }

        $facePhotoFullPath = Storage::disk('public')->path($facePhotoPath);
        $facePhotoSymlinkPath = public_path('storage/' . $facePhotoPath);
        if (file_exists($facePhotoFullPath) && !file_exists($facePhotoSymlinkPath)) {
            $symlinkDir = dirname($facePhotoSymlinkPath);
            if (!is_dir($symlinkDir)) {
                mkdir($symlinkDir, 0755, true);
            }
            copy($facePhotoFullPath, $facePhotoSymlinkPath);
        }

        // Update user with new verification data
        $updateData = [
            'verification_status' => 'pending',
            'verification_note' => null,
            'cin_document_url' => Storage::url($cinPath),
            'face_photo_url' => Storage::url($facePhotoPath),
            'verified_at' => null,
        ];
        
        // Only update hourly_rate if provided (for TRAVAILLEUR users)
        if ($request->has('hourly_rate') && $request->hourly_rate !== null) {
            $updateData['hourly_rate'] = $request->hourly_rate;
        }
        
        $user->update($updateData);

        // Refresh user to get updated values
        $user->refresh();

        return response()->json([
            'message' => 'Verification resubmitted successfully',
            'data' => [
                'verification_status' => $user->verification_status,
                'cin_document_url' => $user->cin_document_url,
                'face_photo_url' => $user->face_photo_url,
                'hourly_rate' => $user->hourly_rate,
            ]
        ], 201);
    }

    // Get current user's verification status
    public function status(Request $request)
    {
        $user = Auth::user();
        
        return response()->json([
            'data' => [
                'verification_status' => $user->verification_status,
                'verification_note' => $user->verification_note,
                'cin_document_url' => $user->cin_document_url,
                'face_photo_url' => $user->face_photo_url,
                'verified_at' => $user->verified_at,
                'hourly_rate' => $user->hourly_rate,
            ]
        ]);
    }

    // Admin: list pending verifications
    public function adminQueue(Request $request)
    {
        $pendingUsers = User::where('verification_status', 'pending')
            ->orderBy('updated_at', 'desc')
            ->get();

        $data = $pendingUsers->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'hourly_rate' => $user->hourly_rate,
                'cin_document_url' => $user->cin_document_url,
                'face_photo_url' => $user->face_photo_url,
                'submitted_at' => $user->updated_at,
            ];
        });

        return response()->json([
            'pending_verifications' => $data
        ]);
    }
} 