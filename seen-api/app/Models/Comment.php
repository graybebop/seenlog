<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    protected $fillable = [
        'work_id',
        'nickname',
        'body',
        'is_visible',
        'visitor_token',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
    ];

    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }
}
