<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdaptationWeight extends Model
{
    public const KIND_TOPIC = 'topic';
    public const KIND_SOURCE = 'source';
    public const KIND_KEYWORD = 'keyword';

    protected $fillable = ['user_id', 'kind', 'key', 'weight'];

    protected function casts(): array
    {
        return ['weight' => 'float'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
