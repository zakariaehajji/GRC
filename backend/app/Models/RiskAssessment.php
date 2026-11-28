<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class RiskAssessment extends Model
{
    use HasUuid;

    protected $fillable = [
        'risk_id', 'client_id', 'engagement_id', 'likelihood', 'impact',
        'score', 'score_type', 'notes', 'assessed_by', 'assessed_at',
    ];

    protected function casts(): array
    {
        return ['assessed_at' => 'datetime'];
    }
}
