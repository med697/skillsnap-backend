<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PortfolioController extends Controller
{
    /**
     * Get the authenticated user's portfolio with all sections and items
     */
    public function myPortfolio()
    {
        $portfolio = Portfolio::where('user_id', Auth::id())
            ->with(['sections' => function ($query) {
                $query->orderBy('order');
            }, 'sections.items' => function ($query) {
                $query->orderBy('order');
            }, 'sections.items.media'])
            ->first();

        if (!$portfolio) {
            return response()->json(['message' => 'Portfolio not found'], 404);
        }

        return response()->json($portfolio);
    }

    /**
     * Create or update the authenticated user's portfolio
     */
    public function upsert(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'public_url' => 'required|string|unique:portfolios,public_url,' . Auth::id() . ',user_id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $portfolio = Portfolio::updateOrCreate(
            ['user_id' => Auth::id()],
            ['public_url' => $request->public_url]
        );

        return response()->json($portfolio, 201);
    }

    /**
     * Reorder sections and items
     */
    public function reorder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'sections' => 'array',
            'sections.*.id' => 'required|integer|exists:portfolio_sections,id',
            'sections.*.order' => 'required|integer|min:0',
            'items' => 'array',
            'items.*.id' => 'required|integer|exists:portfolio_items,id',
            'items.*.order' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Reorder sections
        if ($request->has('sections')) {
            foreach ($request->sections as $sectionData) {
                \App\Models\PortfolioSection::where('id', $sectionData['id'])
                    ->update(['order' => $sectionData['order']]);
            }
        }

        // Reorder items
        if ($request->has('items')) {
            foreach ($request->items as $itemData) {
                \App\Models\PortfolioItem::where('id', $itemData['id'])
                    ->update(['order' => $itemData['order']]);
            }
        }

        return response()->json(['message' => 'Reorder successful']);
    }

    /**
     * Get public portfolio by username
     * Excludes banned workers from public access
     */
    public function publicProfile($username)
    {
        $user = User::where('username', $username)
            ->where('banned', false) // Exclude banned workers from public access
            ->first();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $portfolio = Portfolio::where('user_id', $user->id)
            ->with(['sections' => function ($query) {
                $query->orderBy('order');
            }, 'sections.items' => function ($query) {
                $query->orderBy('order');
            }, 'sections.items.media'])
            ->first();

        if (!$portfolio) {
            return response()->json(['message' => 'Portfolio not found'], 404);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
            ],
            'portfolio' => $portfolio
        ]);
    }

    /**
     * Get live preview of the authenticated user's portfolio
     */
    public function livePreview()
    {
        $portfolio = Portfolio::where('user_id', Auth::id())
            ->with(['sections' => function ($query) {
                $query->orderBy('order');
            }, 'sections.items' => function ($query) {
                $query->orderBy('order');
            }, 'sections.items.media'])
            ->first();

        if (!$portfolio) {
            return response()->json(['message' => 'Portfolio not found'], 404);
        }

        return response()->json([
            'user' => [
                'id' => Auth::user()->id,
                'name' => Auth::user()->name,
                'username' => Auth::user()->username,
            ],
            'portfolio' => $portfolio
        ]);
    }

    /**
     * Get all workers (TRAVAILLEUR role) who have portfolios with comprehensive data
     * Excludes banned workers from being shown to clients
     */
    public function workersWithPortfolios()
    {
        $workers = User::where('role', 'TRAVAILLEUR')
            ->where('banned', false) // Exclude banned workers
            ->whereHas('portfolio')
            ->with([
                'portfolio' => function ($query) {
                    $query->with(['sections' => function ($query) {
                        $query->orderBy('order');
                    }, 'sections.items' => function ($query) {
                        $query->orderBy('order');
                    }, 'sections.items.media']);
                },
                'projects',
                'reviewsReceived',
                'reviewsGiven',
                'interactionsAsClient',
                'interactionsAsWorker'
            ])
            ->get();

        return response()->json([
            'workers' => $workers->map(function ($worker) {
                // Calculate portfolio statistics
                $portfolioStats = $this->calculatePortfolioStats($worker->portfolio);
                
                // Calculate review statistics
                $reviewStats = $this->calculateReviewStats($worker->reviewsReceived);
                
                // Calculate interaction statistics
                $interactionStats = $this->calculateInteractionStats($worker->interactionsAsWorker);

                return [
                    // Basic worker information
                    'id' => $worker->id,
                    'name' => $worker->name,
                    'email' => $worker->email,
                    'username' => $worker->username,
                    'city' => $worker->city,
                    'role' => $worker->role,
                    'main_skill' => $worker->main_skill,
                    'quality_score' => $worker->quality_score,
                    'quality_feedback' => $worker->quality_feedback,
                    'banned' => $worker->banned,
                    'ban_reason' => $worker->ban_reason,
                    'profile_photo_url' => $worker->profile_photo_url,
                    'public_url' => $worker->public_url,
                    'phone' => $worker->phone,
                    'bio' => $worker->bio,
                    'verification_status' => $worker->verification_status,
                    
                    // Portfolio data with detailed sections and items
                    'portfolio' => [
                        'id' => $worker->portfolio->id,
                        'user_id' => $worker->portfolio->user_id,
                        'public_url' => $worker->portfolio->public_url,
                        'created_at' => $worker->portfolio->created_at,
                        'updated_at' => $worker->portfolio->updated_at,
                        'sections' => $worker->portfolio->sections->map(function ($section) {
                            return [
                                'id' => $section->id,
                                'portfolio_id' => $section->portfolio_id,
                                'type' => $section->type,
                                'order' => $section->order,
                                'title' => $section->title,
                                'created_at' => $section->created_at,
                                'updated_at' => $section->updated_at,
                                'items' => $section->items->map(function ($item) {
                                    return [
                                        'id' => $item->id,
                                        'section_id' => $item->section_id,
                                        'title' => $item->title,
                                        'description' => $item->description,
                                        'order' => $item->order,
                                        'skill' => $item->skill,
                                        'has_proof' => $item->has_proof,
                                        'skill_validated' => $item->skill_validated ?? false,
                                        'skill_validated_at' => $item->skill_validated_at ?? null,
                                        'validated_by' => $item->validated_by ?? null,
                                        'validation_notes' => $item->validation_notes ?? null,
                                        'created_at' => $item->created_at,
                                        'updated_at' => $item->updated_at,
                                        // Note: Media is now admin-only, not shown to clients
                                    ];
                                })->filter(function ($item) {
                                    // Only show validated skills or skills that haven't been reviewed yet
                                    // Hide rejected skills (skill_validated = false AND validated_by is not null)
                                    return $item['skill_validated'] === true || $item['validated_by'] === null;
                                })->values()
                            ];
                        })
                    ],
                    
                    // Statistics and analytics
                    'statistics' => [
                        'portfolio' => $portfolioStats,
                        'reviews' => $reviewStats,
                        'interactions' => $interactionStats,
                        'projects_count' => $worker->projects->count(),
                        'total_reviews_received' => $worker->reviewsReceived->count(),
                        'total_reviews_given' => $worker->reviewsGiven->count(),
                        'total_interactions_as_worker' => $worker->interactionsAsWorker->count(),
                        'total_interactions_as_client' => $worker->interactionsAsClient->count(),
                    ],
                    
                    // Related data
                    'projects' => $worker->projects->map(function ($project) {
                        return [
                            'id' => $project->id,
                            'title' => $project->title,
                            'description' => $project->description,
                            'status' => $project->status,
                            'budget' => $project->budget,
                            'created_at' => $project->created_at,
                            'updated_at' => $project->updated_at,
                        ];
                    }),
                    
                    'reviews_received' => $worker->reviewsReceived->map(function ($review) {
                        return [
                            'id' => $review->id,
                            'client_id' => $review->client_id,
                            'rating' => $review->rating,
                            'comment' => $review->comment,
                            'created_at' => $review->created_at,
                            'updated_at' => $review->updated_at,
                        ];
                    }),
                    
                    'interactions_as_worker' => $worker->interactionsAsWorker->map(function ($interaction) {
                        return [
                            'id' => $interaction->id,
                            'client_id' => $interaction->client_id,
                            'type' => $interaction->type,
                            'created_at' => $interaction->created_at,
                            'updated_at' => $interaction->updated_at,
                        ];
                    }),
                    
                    // Timestamps
                    'created_at' => $worker->created_at,
                    'updated_at' => $worker->updated_at,
                ];
            })
        ]);
    }

    /**
     * Get a specific worker's portfolio by user ID
     * Admins can access any worker's portfolio
     * Regular users can only access non-banned workers' portfolios
     */
    public function getWorkerPortfolio($userId)
    {
        $user = User::find($userId);
        
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        // Check if user is a worker
        if ($user->role !== 'TRAVAILLEUR') {
            return response()->json(['message' => 'User is not a worker'], 400);
        }

        // Check access permissions
        $currentUser = Auth::user();
        
        // Admins can access any worker's portfolio
        if ($currentUser->role === 'ADMIN') {
            // Admin can see all data including banned workers
        } else {
            // Regular users cannot see banned workers' portfolios
            if ($user->banned) {
                return response()->json(['message' => 'Worker not found'], 404);
            }
        }

        $portfolio = Portfolio::where('user_id', $user->id)
            ->with(['sections' => function ($query) {
                $query->orderBy('order');
            }, 'sections.items' => function ($query) {
                $query->orderBy('order');
            }, 'sections.items.media'])
            ->first();

        if (!$portfolio) {
            return response()->json(['message' => 'Portfolio not found'], 404);
        }

        // Prepare response data
        $responseData = [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'city' => $user->city,
                'role' => $user->role,
                'main_skill' => $user->main_skill,
                'quality_score' => $user->quality_score,
                'quality_feedback' => $user->quality_feedback,
                'banned' => $user->banned,
                'ban_reason' => $user->ban_reason,
                'profile_photo_url' => $user->profile_photo_url,
                'public_url' => $user->public_url,
                'phone' => $user->phone,
                'bio' => $user->bio,
                'verification_status' => $user->verification_status,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ],
            'portfolio' => [
                'id' => $portfolio->id,
                'user_id' => $portfolio->user_id,
                'public_url' => $portfolio->public_url,
                'created_at' => $portfolio->created_at,
                'updated_at' => $portfolio->updated_at,
                'sections' => $portfolio->sections->map(function ($section) use ($currentUser) {
                    return [
                        'id' => $section->id,
                        'portfolio_id' => $section->portfolio_id,
                        'type' => $section->type,
                        'order' => $section->order,
                        'title' => $section->title,
                        'created_at' => $section->created_at,
                        'updated_at' => $section->updated_at,
                        'items' => $section->items->map(function ($item) use ($currentUser) {
                            $itemData = [
                                'id' => $item->id,
                                'section_id' => $item->section_id,
                                'title' => $item->title,
                                'description' => $item->description,
                                'order' => $item->order,
                                'skill' => $item->skill,
                                'has_proof' => $item->has_proof,
                                'skill_validated' => $item->skill_validated ?? false,
                                'skill_validated_at' => $item->skill_validated_at ?? null,
                                'validated_by' => $item->validated_by ?? null,
                                'validation_notes' => $item->validation_notes ?? null,
                                'created_at' => $item->created_at,
                                'updated_at' => $item->updated_at,
                            ];

                            // Only admins can see media
                            if ($currentUser->role === 'ADMIN') {
                                $itemData['media'] = $item->media->map(function ($media) {
                                    return [
                                        'id' => $media->id,
                                        'item_id' => $media->item_id,
                                        'url' => $media->url,
                                        'type' => $media->type,
                                        'created_at' => $media->created_at,
                                        'updated_at' => $media->updated_at,
                                    ];
                                });
                            }

                            return $itemData;
                        })->filter(function ($item) use ($currentUser) {
                            // For non-admin users, only show validated skills or skills that haven't been reviewed yet
                            // Hide rejected skills (skill_validated = false AND validated_by is not null)
                            if ($currentUser->role !== 'ADMIN') {
                                return $item['skill_validated'] === true || $item['validated_by'] === null;
                            }
                            // Admins can see all items
                            return true;
                        })->values()
                    ];
                })
            ]
        ];

        // Add statistics for admin users
        if ($currentUser->role === 'ADMIN') {
            $portfolioStats = $this->calculatePortfolioStats($portfolio);
            $responseData['statistics'] = $portfolioStats;
        }

        return response()->json($responseData);
    }

    /**
     * Calculate portfolio statistics
     */
    private function calculatePortfolioStats($portfolio)
    {
        if (!$portfolio) {
            return [
                'total_sections' => 0,
                'total_items' => 0,
                'total_media' => 0,
                'items_with_proof' => 0,
                'flagged_items' => 0,
                'flagged_media' => 0,
                'skills_covered' => [],
            ];
        }

        $totalItems = 0;
        $totalMedia = 0;
        $itemsWithProof = 0;
        $validatedSkills = 0;
        $pendingValidation = 0;
        $skillsCovered = [];

        foreach ($portfolio->sections as $section) {
            foreach ($section->items as $item) {
                $totalItems++;
                
                if ($item->has_proof) {
                    $itemsWithProof++;
                }
                
                if ($item->skill_validated ?? false) {
                    $validatedSkills++;
                } elseif ($item->has_proof && $item->validated_by === null) {
                    // Only count as pending if it hasn't been reviewed yet
                    $pendingValidation++;
                }
                
                // Only include skills that are validated or pending (not rejected)
                if ($item->skill && ($item->skill_validated || $item->validated_by === null) && !in_array($item->skill, $skillsCovered)) {
                    $skillsCovered[] = $item->skill;
                }
                
                foreach ($item->media as $media) {
                    $totalMedia++;
                }
            }
        }

        return [
            'total_sections' => $portfolio->sections->count(),
            'total_items' => $totalItems,
            'total_media' => $totalMedia,
            'items_with_proof' => $itemsWithProof,
            'validated_skills' => $validatedSkills,
            'pending_validation' => $pendingValidation,
            'skills_covered' => $skillsCovered,
            'skills_count' => count($skillsCovered),
        ];
    }

    /**
     * Calculate review statistics
     */
    private function calculateReviewStats($reviews)
    {
        if ($reviews->isEmpty()) {
            return [
                'average_rating' => 0,
                'total_reviews' => 0,
                'rating_distribution' => [],
            ];
        }

        $totalRating = 0;
        $ratingDistribution = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];

        foreach ($reviews as $review) {
            $totalRating += $review->rating;
            $ratingDistribution[$review->rating]++;
        }

        return [
            'average_rating' => round($totalRating / $reviews->count(), 2),
            'total_reviews' => $reviews->count(),
            'rating_distribution' => $ratingDistribution,
        ];
    }

    /**
     * Calculate interaction statistics
     */
    private function calculateInteractionStats($interactions)
    {
        if ($interactions->isEmpty()) {
            return [
                'total_interactions' => 0,
                'interaction_types' => [],
            ];
        }

        $interactionTypes = [];
        foreach ($interactions as $interaction) {
            $type = $interaction->type;
            $interactionTypes[$type] = ($interactionTypes[$type] ?? 0) + 1;
        }

        return [
            'total_interactions' => $interactions->count(),
            'interaction_types' => $interactionTypes,
        ];
    }
} 