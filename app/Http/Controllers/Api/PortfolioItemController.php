<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Models\PortfolioSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortfolioItemController extends Controller
{
    public function store(Request $request)
    {
        $section = PortfolioSection::findOrFail($request->input('section_id'));
        $item = $section->items()->create($request->only(['title', 'description', 'order', 'skill', 'has_proof']));
        return response()->json($item, 201);
    }

    public function update(Request $request, $id)
    {
        $item = PortfolioItem::findOrFail($id);
        $item->update($request->only(['title', 'description', 'order', 'skill', 'has_proof']));
        return response()->json($item);
    }

    public function destroy($id)
    {
        $item = PortfolioItem::findOrFail($id);
        $item->delete();
        return response()->json(['message' => 'Item deleted']);
    }

    /**
     * Resubmit a rejected skill for validation
     * Allows workers to try again after rejection
     */
    public function resubmitSkill($id)
    {
        $item = PortfolioItem::findOrFail($id);
        
        // Check if the item belongs to the authenticated user
        if ($item->section->portfolio->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        // Check if the skill was previously rejected
        if ($item->skill_validated || $item->validated_by === null) {
            return response()->json([
                'message' => 'Skill cannot be resubmitted',
                'error' => 'Only rejected skills can be resubmitted'
            ], 400);
        }
        
        // Clear the validation status to allow resubmission
        $item->update([
            'skill_validated' => false,
            'skill_validated_at' => null,
            'validated_by' => null,
            'validation_notes' => null,
        ]);
        
        return response()->json([
            'message' => 'Skill resubmitted successfully',
            'item' => [
                'id' => $item->id,
                'title' => $item->title,
                'skill' => $item->skill,
                'skill_validated' => $item->skill_validated,
                'has_proof' => $item->has_proof,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ]
        ]);
    }

    /**
     * Get rejected skills for the authenticated worker
     * Shows skills that can be resubmitted
     */
    public function myRejectedSkills()
    {
        $rejectedItems = PortfolioItem::whereHas('section.portfolio', function ($query) {
            $query->where('user_id', Auth::id());
        })
        ->where('skill_validated', false)
        ->whereNotNull('validated_by') // Only items that have been reviewed and rejected
        ->with(['section', 'media'])
        ->orderBy('skill_validated_at', 'desc')
        ->get();

        return response()->json([
            'rejected_skills' => $rejectedItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'description' => $item->description,
                    'skill' => $item->skill,
                    'skill_validated' => $item->skill_validated,
                    'skill_validated_at' => $item->skill_validated_at,
                    'validated_by' => $item->validated_by,
                    'validation_notes' => $item->validation_notes,
                    'has_proof' => $item->has_proof,
                    'section' => [
                        'id' => $item->section->id,
                        'title' => $item->section->title,
                        'type' => $item->section->type,
                    ],
                    'media_count' => $item->media->count(),
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            })
        ]);
    }
} 