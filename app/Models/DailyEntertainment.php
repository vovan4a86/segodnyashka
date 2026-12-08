<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyEntertainment extends Model
{
    public const TAROT = 'tarot';
    public const DICE = 'dice';

    protected $fillable = ['user_id', 'date', 'type', 'payload'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
