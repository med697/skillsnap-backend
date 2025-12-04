<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Services\InterfacesServices\UserServiceInterface;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected $userService;

    public function __construct(UserServiceInterface $userService)
    {
        $this->userService = $userService;
    }

    public function index()
    {
        return UserResource::collection($this->userService->all());
    }

    public function show($id)
    {
        return new UserResource($this->userService->find($id));
    }

    public function store(StoreUserRequest $request)
    {
        $user = $this->userService->create($request->validated());
        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, $id)
    {
        $user = $this->userService->update($id, $request->validated());
        return new UserResource($user);
    }

    public function destroy($id)
    {
        $this->userService->delete($id);
        return response()->json(null, 204);
    }

    public function ban($id, Request $request)
    {
        $user = $this->userService->ban($id, $request->input('ban_reason'));
        return new UserResource($user);
    }

    public function unban($id)
    {
        $user = $this->userService->unban($id);
        return new UserResource($user);
    }

    public function verify($id)
    {
        $user = $this->userService->verify($id);
        return new UserResource($user);
    }

    public function unverify($id)
    {
        $user = $this->userService->unverify($id);
        return new UserResource($user);
    }

    public function search(Request $request)
    {
        $filters = $request->only(['banned', 'role', 'email', 'name', 'verification_status']);
        $perPage = $request->input('per_page', $request->input('limit', 15));
        $page = $request->input('page', 1);
        $users = $this->userService->search($filters, $perPage, $page);
        return UserResource::collection($users);
    }

    public function uploadProfilePhoto(Request $request)
    {
        // Try different possible field names that frontend might use
        $file = $request->file('photo') ?? $request->file('profile_photo') ?? $request->file('avatar') ?? $request->file('image') ?? $request->file('file');
        
        if (!$file) {
            return response()->json([
                'message' => 'No file uploaded. Please ensure you are sending a file with one of these field names: photo, profile_photo, avatar, image, or file.',
                'errors' => ['photo' => ['The photo field is required.']]
            ], 422);
        }

        // Validate the file
        $validator = \Validator::make(['photo' => $file], [
            'photo' => 'required|file|image|max:5120', // 5MB max
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        
        // Delete old profile photo if exists
        if ($user->profile_photo && !preg_match('/^https?:\/\//', $user->profile_photo)) {
            $oldPath = str_replace('/storage/', '', $user->profile_photo);
            \Storage::disk('public')->delete($oldPath);
        }
        
        $path = $file->store('portfolio_media', 'public');
        $user->profile_photo = \Storage::url($path);
        $user->save();
        
        // Ensure file is accessible via symlink (Windows workaround)
        $fullPath = \Storage::disk('public')->path($path);
        $symlinkPath = public_path('storage/' . $path);
        if (file_exists($fullPath) && !file_exists($symlinkPath)) {
            $symlinkDir = dirname($symlinkPath);
            if (!is_dir($symlinkDir)) {
                mkdir($symlinkDir, 0755, true);
            }
            copy($fullPath, $symlinkPath);
        }
        
        // Return a simple response that matches what the frontend expects
        return response()->json([
            'profile_photo_url' => $user->profile_photo_url,
            'profile_photo' => $user->profile_photo,
            'message' => 'Profile photo uploaded successfully'
        ]);
    }

    /**
     * Update the authenticated user's profile
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = \Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:users,email,' . $user->id,
            'city' => 'nullable|string|max:255',
            'main_skill' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:1000',
            'quality_feedback' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Update only the fields that are provided
        $updateData = $request->only(['name', 'email', 'city', 'main_skill', 'phone', 'bio', 'quality_feedback']);
        $user->update(array_filter($updateData, fn($value) => $value !== null));

        // Refresh user to get latest data
        $user->refresh();

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => new UserResource($user)
        ], 200);
    }
} 