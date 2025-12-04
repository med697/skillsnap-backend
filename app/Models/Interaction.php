<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Interaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'worker_id',
        'type',
    ];
    // Relationships
    public function client()
    {
        return $this->belongsTo(User::class, 'client_id');
    }
    public function worker()
    {
        return $this->belongsTo(User::class, 'worker_id');
    }
}
