<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AiMetadata\StoreAiMetadataRequest;
use App\Http\Requests\AiMetadata\UpdateAiMetadataRequest;
use App\Http\Resources\AiMetadataResource;
use App\Services\InterfacesServices\AiMetadataServiceInterface;
use Illuminate\Http\Request;

class AiMetadataController extends Controller
{
    protected $aiMetadataService;

    public function __construct(AiMetadataServiceInterface $aiMetadataService)
    {
        $this->aiMetadataService = $aiMetadataService;
    }

    public function index()
    {
        return AiMetadataResource::collection($this->aiMetadataService->all());
    }

    public function show($id)
    {
        return new AiMetadataResource($this->aiMetadataService->find($id));
    }

    public function store(StoreAiMetadataRequest $request)
    {
        $aiMetadata = $this->aiMetadataService->create($request->validated());
        return new AiMetadataResource($aiMetadata);
    }

    public function update(UpdateAiMetadataRequest $request, $id)
    {
        $aiMetadata = $this->aiMetadataService->update($id, $request->validated());
        return new AiMetadataResource($aiMetadata);
    }

    public function destroy($id)
    {
        $this->aiMetadataService->delete($id);
        return response()->json(null, 204);
    }
} 