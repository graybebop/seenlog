<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Work extends Model
{
    protected $fillable = [
        'tmdb_id',
        'media_type',
        'title',
        'original_title',
        'overview',
        'poster_url',
        'backdrop_url',
        'genres',
        'first_air_date',
        'number_of_seasons',
        'number_of_episodes',
        'status',
    ];

    protected $casts = [
        'genres' => 'array',
        'first_air_date' => 'date',
    ];

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reactionCounts(): array
    {
        return $this->reactions()
            ->selectRaw('emoji_type, count(*) as count')
            ->groupBy('emoji_type')
            ->pluck('count', 'emoji_type')
            ->toArray();
    }
}
