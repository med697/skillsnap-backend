<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortfolioItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'section_id',
        'title',
        'description',
        'order',
        'skill',
        'has_proof',
        'skill_validated',
        'skill_validated_at',
        'validated_by',
        'validation_notes',
    ];

    public function section()
    {
        return $this->belongsTo(PortfolioSection::class, 'section_id');
    }

    public function media()
    {
        return $this->hasMany(Media::class, 'item_id');
    }

    // Computed attribute: proof_attached
    public function getProofAttachedAttribute()
    {
        return $this->media()->exists();
    }
} 