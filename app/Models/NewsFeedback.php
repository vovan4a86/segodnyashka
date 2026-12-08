<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsFeedback extends Model
{
    public const INTERESTING = 'interesting';
    public const NOT_INTERESTING = 'not_interesting';

    protected $table = 'news_feedback';

    protected $fillable = ['user_id', 'news_article_id', 'reaction'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(NewsArticle::class, 'news_article_id');
    }
}
