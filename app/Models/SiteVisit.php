<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteVisit extends Model
{
    protected $fillable = [
        'visited_at',
        'path',
        'method',
        'session_id',
        'user_id',
        'ip_hash',
        'user_agent',
        'is_authenticated',
    ];

    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
            'is_authenticated' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
