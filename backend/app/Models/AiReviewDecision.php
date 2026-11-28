<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class AiReviewDecision extends Model
{
    use HasUuid;

    protected $fillable = [
        'ai_suggestion_id', 'decision', 'notes', 'reviewer_id', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }
}
