<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\PortfolioItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:portfolio_items,id',
            'type' => 'required|in:IMAGE,VIDEO,AUDIO,PDF',
            'file' => 'required|file|max:10240', // 10MB
        ]);
        $item = PortfolioItem::findOrFail($request->item_id);
        $file = $request->file('file');
        $path = $file->store('portfolio_media', 'public');
        
        // Ensure file is accessible via symlink (Windows workaround)
        $fullPath = Storage::disk('public')->path($path);
        $symlinkPath = public_path('storage/' . $path);
        if (file_exists($fullPath) && !file_exists($symlinkPath)) {
            $symlinkDir = dirname($symlinkPath);
            if (!is_dir($symlinkDir)) {
                mkdir($symlinkDir, 0755, true);
            }
            copy($fullPath, $symlinkPath);
        }
        
        $media = $item->media()->create([
            'type' => $request->type,
            'url' => Storage::url($path),
        ]);
        // Mark item as having proof
        $item->has_proof = true;
        $item->save();
        return response()->json($media, 201);
    }

    public function destroy($id)
    {
        $media = Media::findOrFail($id);
        // Optionally delete file from storage
        if ($media->url) {
            $relativePath = Str::after($media->url, '/storage/');
            Storage::disk('public')->delete($relativePath);
        }
        $media->delete();
        return response()->json(['message' => 'Media deleted']);
    }
} 