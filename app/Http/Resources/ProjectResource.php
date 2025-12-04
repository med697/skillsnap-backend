<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'media_url' => $this->media_url,
            'tags' => $this->tags,
            'detected_skill' => $this->detected_skill,
            'user_id' => $this->user_id,
            'project_quality_score' => $this->project_quality_score,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 