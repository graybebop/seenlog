<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reaction extends Model
{
    protected $fillable = [
        'work_id',
        'emoji_type',
        'visitor_token',
    ];

    public function work(): BelongsTo
    {
        return $this->belongsTo(Work::class);
    }
}
