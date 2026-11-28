<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class MaturityAssessment extends Model
{
    use HasUuid;

    protected $fillable = [
        'client_id',
        'engagement_id',
        'maturity_model_id',
        'maturity_domain_id',
        'current_level',
        'target_level',
        'notes',
        'assessed_by',
        'assessment_date',
    ];

    protected function casts(): array
    {
        return [
            'assessment_date' => 'date',
        ];
    }
}
