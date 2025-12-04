<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'city' => $this->city,
            'role' => $this->role,
            'main_skill' => $this->main_skill,
            'quality_score' => $this->quality_score,
            'quality_feedback' => $this->quality_feedback,
            'banned' => $this->banned,
            'ban_reason' => $this->ban_reason,
            'verification_status' => $this->verification_status,
            'phone' => $this->phone,
            'bio' => $this->bio,
            'profile_photo_url' => $this->profile_photo_url,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
} 