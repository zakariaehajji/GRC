<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Risk extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id', 'engagement_id', 'reference', 'title', 'description', 'business_process',
        'threat_id', 'vulnerability_id', 'consequences', 'existing_controls', 'likelihood',
        'impact', 'inherent_score', 'risk_owner', 'risk_category', 'treatment_strategy',
        'treatment_actions', 'residual_likelihood', 'residual_impact', 'residual_score',
        'acceptance_status', 'status',
    ];
}
