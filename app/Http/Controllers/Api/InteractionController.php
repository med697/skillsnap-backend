<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Interaction\StoreInteractionRequest;
use App\Http\Requests\Interaction\UpdateInteractionRequest;
use App\Http\Resources\InteractionResource;
use App\Services\InterfacesServices\InteractionServiceInterface;
use Illuminate\Http\Request;

class InteractionController extends Controller
{
    protected $interactionService;

    public function __construct(InteractionServiceInterface $interactionService)
    {
        $this->interactionService = $interactionService;
    }

    public function index()
    {
        return InteractionResource::collection($this->interactionService->all());
    }

    public function show($id)
    {
        return new InteractionResource($this->interactionService->find($id));
    }

    public function store(StoreInteractionRequest $request)
    {
        $interaction = $this->interactionService->create($request->validated());
        return new InteractionResource($interaction);
    }

    public function update(UpdateInteractionRequest $request, $id)
    {
        $interaction = $this->interactionService->update($id, $request->validated());
        return new InteractionResource($interaction);
    }

    public function destroy($id)
    {
        $this->interactionService->delete($id);
        return response()->json(null, 204);
    }
} 