<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PortfolioSection extends Model
{
    use HasFactory;

    protected $fillable = [
        'portfolio_id',
        'type',
        'order',
        'title',
    ];

    public function portfolio()
    {
        return $this->belongsTo(Portfolio::class);
    }

    public function items()
    {
        return $this->hasMany(PortfolioItem::class, 'section_id');
    }
} 