<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Interest extends Model
{
    protected $fillable = ['slug', 'title', 'emoji', 'keywords', 'sort'];

    protected function casts(): array
    {
        return ['keywords' => 'array'];
    }

    public function profiles(): BelongsToMany
    {
        return $this->belongsToMany(Profile::class)->withPivot('weight')->withTimestamps();
    }
}
