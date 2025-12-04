<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiMetadata extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'tags_detected',
        'skill_detected',
        'feedback',
        'thumbnail_url',
    ];
    // Relationships
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
