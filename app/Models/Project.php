<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'media_url',
        'tags',
        'detected_skill',
        'user_id',
        'project_quality_score',
    ];
    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function aiMetadata()
    {
        return $this->hasOne(AiMetadata::class);
    }
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}
