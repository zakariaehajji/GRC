<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class EngagementRiskSetting extends Model
{
    use HasUuid;

    protected $fillable = [
        'engagement_id', 'client_id', 'low_max', 'moderate_max', 'high_max',
        'likelihood_labels', 'impact_labels',
    ];

    protected function casts(): array
    {
        return [
            'likelihood_labels' => 'array',
            'impact_labels' => 'array',
        ];
    }
}
