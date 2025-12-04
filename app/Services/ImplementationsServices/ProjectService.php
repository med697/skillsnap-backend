<?php

namespace App\Services\ImplementationsServices;

use App\Models\Project;
use App\Services\InterfacesServices\ProjectServiceInterface;

class ProjectService implements ProjectServiceInterface
{
    public function all()
    {
        return Project::all();
    }

    public function find($id)
    {
        return Project::findOrFail($id);
    }

    public function create(array $data)
    {
        return Project::create($data);
    }

    public function update($id, array $data)
    {
        $project = Project::findOrFail($id);
        $project->update($data);
        return $project;
    }

    public function delete($id)
    {
        $project = Project::findOrFail($id);
        $project->delete();
        return true;
    }
} 