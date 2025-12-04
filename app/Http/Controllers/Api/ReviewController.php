<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Review\UpdateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Services\InterfacesServices\ReviewServiceInterface;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    protected $reviewService;

    public function __construct(ReviewServiceInterface $reviewService)
    {
        $this->reviewService = $reviewService;
    }

    public function index()
    {
        return ReviewResource::collection($this->reviewService->all());
    }

    public function show($id)
    {
        return new ReviewResource($this->reviewService->find($id));
    }

    public function store(StoreReviewRequest $request)
    {
        $review = $this->reviewService->create($request->validated());
        return new ReviewResource($review);
    }

    public function update(UpdateReviewRequest $request, $id)
    {
        $review = $this->reviewService->update($id, $request->validated());
        return new ReviewResource($review);
    }

    public function destroy($id)
    {
        $this->reviewService->delete($id);
        return response()->json(null, 204);
    }
} 