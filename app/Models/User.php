<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }

    public function newsFeedback(): HasMany
    {
        return $this->hasMany(NewsFeedback::class);
    }

    public function adaptationWeights(): HasMany
    {
        return $this->hasMany(AdaptationWeight::class);
    }

    /** Профиль создаётся лениво — при первом обращении. */
    public function ensureProfile(): Profile
    {
        return $this->profile()->firstOrCreate(
            ['user_id' => $this->id],
            ['timezone' => config('segodnyashka.default_timezone')],
        );
    }
}
