<?php

namespace App\Models;

use App\Enums\ZodiacSign;
use App\Services\ProfileInsights;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Profile extends Model
{
    protected $fillable = [
        'user_id',
        'birth_date',
        'timezone',
        'adaptation_enabled',
        'onboarded_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'adaptation_enabled' => 'boolean',
            'onboarded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(Interest::class)
            ->withPivot('weight')
            ->withTimestamps()
            ->orderBy('interests.sort');
    }

    public function isOnboarded(): bool
    {
        return $this->onboarded_at !== null && $this->birth_date !== null;
    }

    public function age(): ?int
    {
        return $this->birth_date
            ? app(ProfileInsights::class)->age($this->birth_date, $this->timezone)
            : null;
    }

    public function zodiac(): ?ZodiacSign
    {
        return $this->birth_date
            ? app(ProfileInsights::class)->sign($this->birth_date)
            : null;
    }
}
