<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
class User extends Authenticatable {
    use HasApiTokens, Notifiable;
    protected $fillable = ['name', 'email', 'password', 'phone', 'role', 'business_name', 'address', 'lat', 'lng', 'avatar_path', 'status', 'preferences', 'bank_details'];
    protected $hidden = ['password', 'remember_token'];
    protected $appends = ['avatar_url'];
    protected function casts(): array { return ['password' => 'hashed', 'lat' => 'float', 'lng' => 'float', 'preferences' => 'array']; }
    public function getAvatarUrlAttribute(): ?string { return $this->avatar_path ? asset('storage/' . $this->avatar_path) : null; }
    public function alerts() { return $this->hasMany(Alert::class); }
}
