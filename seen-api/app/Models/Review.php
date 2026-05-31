<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'work_id',
        'rating',
        'comment',
        'watched_at',
        'is_public',
    ];

    protected $casts = [
        'watched_at' => 'date',
        'is_public' => 'boolean',
    ];

    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }
}
