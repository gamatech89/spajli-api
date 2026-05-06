<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['email', 'password', 'role', 'locale', 'referral_code'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function employer()
    {
        return $this->hasOne(Employer::class);
    }

    public function candidate()
    {
        return $this->hasOne(Candidate::class);
    }

    public function isEmployer(): bool
    {
        return $this->role === 'employer';
    }
    public function isCandidate(): bool
    {
        return $this->role === 'candidate';
    }
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function referrals()
    {
        return $this->hasMany(Referral::class, 'referrer_user_id');
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (!$user->referral_code) {
                $user->referral_code = strtoupper(substr(md5(uniqid()), 0, 8));
            }
        });
    }
}