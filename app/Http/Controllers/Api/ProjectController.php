<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Services\InterfacesServices\ProjectServiceInterface;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    protected $projectService;

    public function __construct(ProjectServiceInterface $projectService)
    {
        $this->projectService = $projectService;
    }

    public function index()
    {
        return ProjectResource::collection($this->projectService->all());
    }

    public function show($id)
    {
        return new ProjectResource($this->projectService->find($id));
    }

    public function store(StoreProjectRequest $request)
    {
        $project = $this->projectService->create($request->validated());
        return new ProjectResource($project);
    }

    public function update(UpdateProjectRequest $request, $id)
    {
        $project = $this->projectService->update($id, $request->validated());
        return new ProjectResource($project);
    }

    public function destroy($id)
    {
        $this->projectService->delete($id);
        return response()->json(null, 204);
    }
} 