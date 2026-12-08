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

    /**
     * Профиль создаётся лениво — при первом обращении.
     *
     * Результат запоминается в связи `profile` этого экземпляра User: за один запрос
     * плитки обращаются к профилю десятки раз (часовой пояс, возраст, интересы),
     * и без этого каждое обращение было бы отдельным SQL-запросом.
     * Изменения идут через тот же объект ($profile->update()), поэтому он остаётся актуальным.
     */
    public function ensureProfile(): Profile
    {
        if ($this->relationLoaded('profile') && $this->getRelation('profile') instanceof Profile) {
            return $this->getRelation('profile');
        }

        $profile = $this->profile()->firstOrCreate(
            ['user_id' => $this->id],
            ['timezone' => config('segodnyashka.default_timezone')],
        );

        $this->setRelation('profile', $profile);

        return $profile;
    }
}
