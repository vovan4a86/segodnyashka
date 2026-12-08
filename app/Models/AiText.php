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

    protected $fillable = ['kind', 'sign', 'date', 'status', 'content', 'error', 'attempts'];

    protected function casts(): array
    {
        return ['date' => 'date', 'attempts' => 'integer'];
    }
}
