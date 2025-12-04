<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BeforeAfterProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BeforeAfterProjectController extends Controller
{
    /**
     * Get all before/after projects for the authenticated user
     */
    public function index()
    {
        $projects = BeforeAfterProject::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'projects' => $projects->map(function ($project) {
                return [
                    'id' => $project->id,
                    'user_id' => $project->user_id,
                    'before_image_url' => $project->before_image_url,
                    'after_image_url' => $project->after_image_url,
                    'description' => $project->description,
                    'created_at' => $project->created_at,
                    'updated_at' => $project->updated_at,
                ];
            })
        ]);
    }

    /**
     * Get a specific before/after project
     */
    public function show($id)
    {
        $project = BeforeAfterProject::where('user_id', Auth::id())
            ->findOrFail($id);

        return response()->json([
            'id' => $project->id,
            'user_id' => $project->user_id,
            'before_image_url' => $project->before_image_url,
            'after_image_url' => $project->after_image_url,
            'description' => $project->description,
            'created_at' => $project->created_at,
            'updated_at' => $project->updated_at,
        ]);
    }

    /**
     * Create a new before/after project
     */
    public function store(Request $request)
    {
        $request->validate([
            'before_image' => 'required|file|image|max:5120', // 5MB max
            'after_image' => 'required|file|image|max:5120', // 5MB max
            'description' => 'required|string|max:1000',
        ]);

        $beforePath = $request->file('before_image')->store('before_after_projects', 'public');
        $afterPath = $request->file('after_image')->store('before_after_projects', 'public');

        // Ensure files are accessible via symlink (Windows workaround)
        $beforeFullPath = Storage::disk('public')->path($beforePath);
        $beforeSymlinkPath = public_path('storage/' . $beforePath);
        if (file_exists($beforeFullPath) && !file_exists($beforeSymlinkPath)) {
            $symlinkDir = dirname($beforeSymlinkPath);
            if (!is_dir($symlinkDir)) {
                mkdir($symlinkDir, 0755, true);
            }
            copy($beforeFullPath, $beforeSymlinkPath);
        }

        $afterFullPath = Storage::disk('public')->path($afterPath);
        $afterSymlinkPath = public_path('storage/' . $afterPath);
        if (file_exists($afterFullPath) && !file_exists($afterSymlinkPath)) {
            $symlinkDir = dirname($afterSymlinkPath);
            if (!is_dir($symlinkDir)) {
                mkdir($symlinkDir, 0755, true);
            }
            copy($afterFullPath, $afterSymlinkPath);
        }

        $project = BeforeAfterProject::create([
            'user_id' => Auth::id(),
            'before_image_path' => Storage::url($beforePath),
            'after_image_path' => Storage::url($afterPath),
            'description' => $request->description,
        ]);

        return response()->json([
            'id' => $project->id,
            'user_id' => $project->user_id,
            'before_image_url' => $project->before_image_url,
            'after_image_url' => $project->after_image_url,
            'description' => $project->description,
            'created_at' => $project->created_at,
            'updated_at' => $project->updated_at,
        ], 201);
    }

    /**
     * Update a before/after project
     */
    public function update(Request $request, $id)
    {
        $project = BeforeAfterProject::where('user_id', Auth::id())
            ->findOrFail($id);

        $request->validate([
            'before_image' => 'sometimes|file|image|max:5120',
            'after_image' => 'sometimes|file|image|max:5120',
            'description' => 'sometimes|nullable|string|max:1000',
        ]);

        $data = [];

        // Always preserve description - only update if a new valid one is provided
        if ($request->has('description') && $request->description !== null && trim($request->description) !== '') {
            // New description provided - update it
            $data['description'] = trim($request->description);
        } else {
            // No valid description provided - preserve existing one
            $data['description'] = $project->description;
        }

        // Always preserve existing image paths, only update if new files are provided
        $data['before_image_path'] = $project->before_image_path;
        $data['after_image_path'] = $project->after_image_path;

        if ($request->hasFile('before_image')) {
            // Delete old image (only if it's a local file, not external URL)
            if ($project->before_image_path && !preg_match('/^https?:\/\//', $project->before_image_path)) {
                $oldPath = str_replace('/storage/', '', $project->before_image_path);
                Storage::disk('public')->delete($oldPath);
            }
            $beforePath = $request->file('before_image')->store('before_after_projects', 'public');
            $data['before_image_path'] = Storage::url($beforePath);
            
            // Ensure file is accessible via symlink (Windows workaround)
            $fullPath = Storage::disk('public')->path($beforePath);
            $symlinkPath = public_path('storage/' . $beforePath);
            if (file_exists($fullPath) && !file_exists($symlinkPath)) {
                // Create directory if needed
                $symlinkDir = dirname($symlinkPath);
                if (!is_dir($symlinkDir)) {
                    mkdir($symlinkDir, 0755, true);
                }
                // Copy file to symlink location as fallback
                copy($fullPath, $symlinkPath);
            }
        }

        if ($request->hasFile('after_image')) {
            // Delete old image (only if it's a local file, not external URL)
            if ($project->after_image_path && !preg_match('/^https?:\/\//', $project->after_image_path)) {
                $oldPath = str_replace('/storage/', '', $project->after_image_path);
                Storage::disk('public')->delete($oldPath);
            }
            $afterPath = $request->file('after_image')->store('before_after_projects', 'public');
            $data['after_image_path'] = Storage::url($afterPath);
            
            // Ensure file is accessible via symlink (Windows workaround)
            $fullPath = Storage::disk('public')->path($afterPath);
            $symlinkPath = public_path('storage/' . $afterPath);
            if (file_exists($fullPath) && !file_exists($symlinkPath)) {
                // Create directory if needed
                $symlinkDir = dirname($symlinkPath);
                if (!is_dir($symlinkDir)) {
                    mkdir($symlinkDir, 0755, true);
                }
                // Copy file to symlink location as fallback
                copy($fullPath, $symlinkPath);
            }
        }

        // Always update (description is always included to preserve it)
        $project->update($data);

        // Refresh model to get updated values
        $project->refresh();

        return response()->json([
            'id' => $project->id,
            'user_id' => $project->user_id,
            'before_image_url' => $project->before_image_url,
            'after_image_url' => $project->after_image_url,
            'description' => $project->description,
            'created_at' => $project->created_at,
            'updated_at' => $project->updated_at,
        ]);
    }

    /**
     * Delete a before/after project
     */
    public function destroy($id)
    {
        $project = BeforeAfterProject::where('user_id', Auth::id())
            ->findOrFail($id);

        // Delete images from storage
        if ($project->before_image_path && !preg_match('/^https?:\/\//', $project->before_image_path)) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $project->before_image_path));
        }
        if ($project->after_image_path && !preg_match('/^https?:\/\//', $project->after_image_path)) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $project->after_image_path));
        }

        $project->delete();

        return response()->json(['message' => 'Project deleted successfully']);
    }

    /**
     * Get all before/after projects for a specific user (public)
     * Excludes projects from banned workers
     */
    public function userProjects($userId)
    {
        // First check if the user is banned
        $user = \App\Models\User::where('id', $userId)
            ->where('banned', false) // Exclude banned workers
            ->first();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $projects = BeforeAfterProject::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'projects' => $projects->map(function ($project) {
                return [
                    'id' => $project->id,
                    'before_image_url' => $project->before_image_url,
                    'after_image_url' => $project->after_image_url,
                    'description' => $project->description,
                    'created_at' => $project->created_at,
                ];
            })
        ]);
    }
}
