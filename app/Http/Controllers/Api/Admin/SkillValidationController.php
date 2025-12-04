<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SkillValidationController extends Controller
{
    /**
     * Get all pending skill validation requests
     */
    public function pendingRequests()
    {
        $pendingItems = PortfolioItem::where('has_proof', true)
            ->where('skill_validated', false)
            ->whereNull('validated_by') // Exclude items that have been reviewed by admin
            ->with(['section.portfolio.user', 'media'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'pending_requests' => $pendingItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'description' => $item->description,
                    'skill' => $item->skill,
                    'has_proof' => $item->has_proof,
                    'skill_validated' => $item->skill_validated,
                    'created_at' => $item->created_at,
                    'user' => [
                        'id' => $item->section->portfolio->user->id,
                        'name' => $item->section->portfolio->user->name,
                        'email' => $item->section->portfolio->user->email,
                    ],
                    'media' => $item->media->map(function ($media) {
                        return [
                            'id' => $media->id,
                            'type' => $media->type,
                            'url' => $media->url,
                        ];
                    }),
                ];
            })
        ]);
    }

    /**
     * Validate a skill
     */
    public function validateSkill(Request $request, $itemId)
    {
        $request->validate([
            'validation_notes' => 'nullable|string|max:1000',
        ]);

        $item = PortfolioItem::with(['section.portfolio.user'])
            ->findOrFail($itemId);

        $item->update([
            'skill_validated' => true,
            'skill_validated_at' => now(),
            'validated_by' => Auth::user()->name,
            'validation_notes' => $request->validation_notes,
        ]);

        return response()->json([
            'message' => 'Skill validated successfully',
            'item' => [
                'id' => $item->id,
                'title' => $item->title,
                'skill' => $item->skill,
                'skill_validated' => $item->skill_validated,
                'skill_validated_at' => $item->skill_validated_at,
                'validated_by' => $item->validated_by,
                'validation_notes' => $item->validation_notes,
                'user' => [
                    'id' => $item->section->portfolio->user->id,
                    'name' => $item->section->portfolio->user->name,
                ],
            ]
        ]);
    }

    /**
     * Reject a skill validation request
     */
    public function rejectSkill(Request $request, $itemId)
    {
        $request->validate([
            'validation_notes' => 'required|string|max:1000',
        ]);

        $item = PortfolioItem::with(['section.portfolio.user'])
            ->findOrFail($itemId);

        $item->update([
            'skill_validated' => false,
            'skill_validated_at' => now(),
            'validated_by' => Auth::user()->name,
            'validation_notes' => $request->validation_notes,
        ]);

        return response()->json([
            'message' => 'Skill validation rejected',
            'item' => [
                'id' => $item->id,
                'title' => $item->title,
                'skill' => $item->skill,
                'skill_validated' => $item->skill_validated,
                'skill_validated_at' => $item->skill_validated_at,
                'validated_by' => $item->validated_by,
                'validation_notes' => $item->validation_notes,
                'user' => [
                    'id' => $item->section->portfolio->user->id,
                    'name' => $item->section->portfolio->user->name,
                ],
            ]
        ]);
    }

    /**
     * Get all validated skills
     */
    public function validatedSkills()
    {
        $validatedItems = PortfolioItem::where('skill_validated', true)
            ->with(['section.portfolio.user'])
            ->orderBy('skill_validated_at', 'desc')
            ->get();

        return response()->json([
            'validated_skills' => $validatedItems->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'description' => $item->description,
                    'skill' => $item->skill,
                    'skill_validated' => $item->skill_validated,
                    'skill_validated_at' => $item->skill_validated_at,
                    'validated_by' => $item->validated_by,
                    'validation_notes' => $item->validation_notes,
                    'user' => [
                        'id' => $item->section->portfolio->user->id,
                        'name' => $item->section->portfolio->user->name,
                        'email' => $item->section->portfolio->user->email,
                    ],
                ];
            })
        ]);
    }

    /**
     * Get all rejected skills
     */
    public function rejectedSkills()
    {
        $rejectedItems = PortfolioItem::where('skill_validated', false)
            ->whereNotNull('validated_by') // Only items that have been reviewed and rejected
            ->with(['section.portfolio.user'])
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
                    'user' => [
                        'id' => $item->section->portfolio->user->id,
                        'name' => $item->section->portfolio->user->name,
                        'email' => $item->section->portfolio->user->email,
                    ],
                ];
            })
        ]);
    }

    /**
     * Get validation statistics
     */
    public function statistics()
    {
        $totalPending = PortfolioItem::where('has_proof', true)
            ->where('skill_validated', false)
            ->whereNull('validated_by') // Only truly pending items
            ->count();

        $totalValidated = PortfolioItem::where('skill_validated', true)
            ->count();

        $totalRejected = PortfolioItem::where('skill_validated', false)
            ->whereNotNull('validated_by') // Items that have been reviewed and rejected
            ->count();

        return response()->json([
            'statistics' => [
                'pending_requests' => $totalPending,
                'validated_skills' => $totalValidated,
                'rejected_skills' => $totalRejected,
                'total_with_proof' => $totalPending + $totalValidated + $totalRejected,
            ]
        ]);
    }
}
