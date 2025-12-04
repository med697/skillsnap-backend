<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PortfolioItemResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'section_id' => $this->section_id,
            'title' => $this->title,
            'description' => $this->description,
            'order' => $this->order,
            'skill' => $this->skill,
            'has_proof' => $this->has_proof,
            'skill_validated' => $this->skill_validated,
            'skill_validated_at' => $this->skill_validated_at,
            'validated_by' => $this->validated_by,
            'validation_notes' => $this->validation_notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            // 'media' => MediaResource::collection($this->whenLoaded('media')), // Only for admin endpoints
            // 'proof_attached' => $this->proof_attached, // Only for admin endpoints if needed
        ];
    }
} 