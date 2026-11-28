<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Response extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'assessment_id', 'question_id', 'client_id', 'engagement_id', 'answer_status',
        'answer_value', 'explanation', 'interview_source', 'assessment_date',
        'assessor_id', 'confidence_level', 'validation_status',
    ];

    protected function casts(): array
    {
        return ['assessment_date' => 'date'];
    }
}
