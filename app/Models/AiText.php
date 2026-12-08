<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiText extends Model
{
    public const KIND_HOROSCOPE = 'horoscope';
    public const KIND_SETTING = 'setting';

    public const PENDING = 'pending';
    public const READY = 'ready';
    public const FAILED = 'failed';

    public const SOURCE_AI = 'ai';
    public const SOURCE_OFFLINE = 'offline';

    protected $fillable = ['kind', 'sign', 'date', 'status', 'source', 'content', 'error', 'attempts', 'started_at'];

    protected function casts(): array
    {
        return ['date' => 'date', 'attempts' => 'integer', 'started_at' => 'datetime'];
    }

    public function isOffline(): bool
    {
        return $this->source === self::SOURCE_OFFLINE;
    }
}
