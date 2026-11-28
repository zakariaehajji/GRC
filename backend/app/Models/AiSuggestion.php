<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiSuggestion extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'ai_job_id', 'client_id', 'engagement_id', 'suggestion_type', 'description',
        'source_references', 'confidence', 'reasoning_summary', 'suggested_action', 'review_status',
    ];

    protected function casts(): array
    {
        return [
            'source_references' => 'array',
            'confidence' => 'decimal:2',
        ];
    }
}
