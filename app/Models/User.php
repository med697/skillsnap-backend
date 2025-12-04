<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str; // Added for Str::slug

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'city',
        'role',
        'main_skill',
        'quality_score',
        'quality_feedback',
        'username', // NEW
        'banned', // NEW
        'ban_reason', // NEW
        'verification_status', // NEW: replaces is_verified
        'verification_note', // NEW
        'cin_document_url', // NEW
        'face_photo_url', // NEW
        'verified_at', // NEW
        'signature_token', // NEW
        'hourly_rate', // NEW
        'profile_photo', // NEW
        'phone', // NEW
        'bio', // NEW
        'trust_flag', // NEW
        'stripe_account_id', // NEW: Stripe Connect account ID
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'banned' => 'boolean', // NEW
        'verified_at' => 'datetime', // NEW
        'hourly_rate' => 'decimal:2', // NEW
        'trust_flag' => 'boolean', // NEW
    ];

    // Role constants
    const ROLE_ADMIN = 'ADMIN';
    const ROLE_CLIENT = 'CLIENT';
    const ROLE_TRAVAILLEUR = 'TRAVAILLEUR';

    // Relationships
    public function projects()
    {
        return $this->hasMany(Project::class);
    }
    
    public function reviewsReceived()
    {
        return $this->hasMany(Review::class, 'user_id');
    }
    
    public function reviewsGiven()
    {
        return $this->hasMany(Review::class, 'client_id');
    }
    
    public function interactionsAsClient()
    {
        return $this->hasMany(Interaction::class, 'client_id');
    }
    
    public function interactionsAsWorker()
    {
        return $this->hasMany(Interaction::class, 'worker_id');
    }

    public function portfolio()
    {
        return $this->hasOne(Portfolio::class);
    }

    public function beforeAfterProjects()
    {
        return $this->hasMany(BeforeAfterProject::class);
    }

    public function workAgreementsAsClient()
    {
        return $this->hasMany(WorkAgreement::class, 'client_id');
    }

    public function workAgreementsAsWorker()
    {
        return $this->hasMany(WorkAgreement::class, 'worker_id');
    }

    // Mutator for public_url
    public function getPublicUrlAttribute()
    {
        return 'https://skillsnap.io/' . ($this->username ?? Str::slug($this->name));
    }

    // Mutator for profile_photo_url
    public function getProfilePhotoUrlAttribute()
    {
        if (!$this->profile_photo) return null;
        
        // If it's already a full URL (external), return as is
        if (preg_match('/^https?:\/\//', $this->profile_photo)) {
            return $this->profile_photo;
        }
        
        // If it's a relative path, prepend the app URL
        if (str_starts_with($this->profile_photo, '/')) {
            return rtrim(config('app.url'), '/') . $this->profile_photo;
        }
        
        // Fallback: assume it's a relative path and prepend app URL
        return rtrim(config('app.url'), '/') . '/' . ltrim($this->profile_photo, '/');
    }

    // Mutator for cin_document_url
    public function getCinDocumentUrlAttribute()
    {
        // Get raw value from attributes to avoid recursion
        $value = $this->attributes['cin_document_url'] ?? null;
        
        if (!$value) return null;
        
        // If it's already a full URL (external), return as is
        if (preg_match('/^https?:\/\//', $value)) {
            return $value;
        }
        
        // If it's a relative path, prepend the app URL
        if (str_starts_with($value, '/')) {
            return rtrim(config('app.url'), '/') . $value;
        }
        
        // Fallback: assume it's a relative path and prepend app URL
        return rtrim(config('app.url'), '/') . '/' . ltrim($value, '/');
    }

    // Mutator for face_photo_url
    public function getFacePhotoUrlAttribute()
    {
        // Get raw value from attributes to avoid recursion
        $value = $this->attributes['face_photo_url'] ?? null;
        
        if (!$value) return null;
        
        // If it's already a full URL (external), return as is
        if (preg_match('/^https?:\/\//', $value)) {
            return $value;
        }
        
        // If it's a relative path, prepend the app URL
        if (str_starts_with($value, '/')) {
            return rtrim(config('app.url'), '/') . $value;
        }
        
        // Fallback: assume it's a relative path and prepend app URL
        return rtrim(config('app.url'), '/') . '/' . ltrim($value, '/');
    }

    // Role checking methods
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isClient(): bool
    {
        return $this->role === self::ROLE_CLIENT;
    }

    public function isTravailleur(): bool
    {
        return $this->role === self::ROLE_TRAVAILLEUR;
    }

    public function hasRole(string $role): bool
    {
        return $this->role === strtoupper($role);
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, array_map('strtoupper', $roles));
    }

    // Get user data for API response
    public function getAuthData(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'city' => $this->city,
            'main_skill' => $this->main_skill,
            'quality_score' => $this->quality_score,
            'quality_feedback' => $this->quality_feedback,
            'profile_photo_url' => $this->profile_photo_url,
            'phone' => $this->phone,
            'bio' => $this->bio,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'verification_status' => $this->verification_status,
            'verification_note' => $this->verification_note,
            'cin_document_url' => $this->cin_document_url,
            'face_photo_url' => $this->face_photo_url,
            'verified_at' => $this->verified_at,
            'hourly_rate' => $this->hourly_rate,
            'banned' => $this->banned,
            'ban_reason' => $this->ban_reason,
            'trust_flag' => $this->trust_flag,
        ];
    }
}
