<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasVersion7Uuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class View extends Model
{
    use HasFactory;
    use HasVersion7Uuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'video_id',
        'user_id',
        'session_id',
        'timestamp_from',
        'timestamp_to',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'timestamp_from' => 'float',
            'timestamp_to' => 'float',
            'created_at' => 'datetime',
        ];
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
