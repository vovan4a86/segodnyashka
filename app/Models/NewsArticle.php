<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsArticle extends Model
{
    protected $fillable = [
        'url_hash', 'title', 'source', 'url', 'summary', 'published_at', 'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(NewsFeedback::class);
    }
}
