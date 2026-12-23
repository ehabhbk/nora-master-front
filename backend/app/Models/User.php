<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'avatar', 'status', 'region_id', 'organization', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles() { return $this->belongsToMany(Role::class); }
    public function region() { return $this->belongsTo(Region::class); }
    public function farmer() { return $this->hasOne(Farmer::class); }
    public function consumerProfile() { return $this->hasOne(ConsumerProfile::class); }
    public function notifications() { return $this->hasMany(Notification::class); }

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        return $this->roles()->whereIn('slug', $roles)->exists();
    }

    public function hasPermission(string $permission): bool
    {
        return $this->roles()->whereHas('permissions', fn($q) => $q->where('slug', $permission))->exists();
    }

    public function roleSlugs(): array
    {
        return $this->roles()->pluck('slug')->all();
    }
}
