<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BeforeAfterProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'before_image_path',
        'after_image_path',
        'description',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Mutator for before_image_url
    public function getBeforeImageUrlAttribute()
    {
        if (!$this->before_image_path) return null;
        
        // If it's already a full URL (external), return as is
        if (preg_match('/^https?:\/\//', $this->before_image_path)) {
            return $this->before_image_path;
        }
        
        // If it's a relative path, prepend the app URL
        if (str_starts_with($this->before_image_path, '/')) {
            return rtrim(config('app.url'), '/') . $this->before_image_path;
        }
        
        // Fallback: assume it's a relative path and prepend app URL
        return rtrim(config('app.url'), '/') . '/' . ltrim($this->before_image_path, '/');
    }

    // Mutator for after_image_url
    public function getAfterImageUrlAttribute()
    {
        if (!$this->after_image_path) return null;
        
        // If it's already a full URL (external), return as is
        if (preg_match('/^https?:\/\//', $this->after_image_path)) {
            return $this->after_image_path;
        }
        
        // If it's a relative path, prepend the app URL
        if (str_starts_with($this->after_image_path, '/')) {
            return rtrim(config('app.url'), '/') . $this->after_image_path;
        }
        
        // Fallback: assume it's a relative path and prepend app URL
        return rtrim(config('app.url'), '/') . '/' . ltrim($this->after_image_path, '/');
    }
}
