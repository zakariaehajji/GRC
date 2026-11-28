<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EngagementFieldState extends Model
{
    use HasUuid;

    protected $fillable = [
        'engagement_id', 'current_day', 'day_started_on', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'day_started_on' => 'date',
        ];
    }

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(Engagement::class);
    }
}
