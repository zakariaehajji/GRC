<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RiskAcceptance extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'risk_id', 'client_id', 'engagement_id', 'accepted_by_name',
        'accepted_on', 'rationale', 'review_date', 'status',
    ];

    protected function casts(): array
    {
        return [
            'accepted_on' => 'date',
            'review_date' => 'date',
        ];
    }
}
