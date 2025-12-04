<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PortfolioSectionResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'portfolio_id' => $this->portfolio_id,
            'type' => $this->type,
            'order' => $this->order,
            'title' => $this->title,
            'items' => PortfolioItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 