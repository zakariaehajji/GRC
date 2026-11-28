<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RiskTreatment extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'risk_id', 'client_id', 'engagement_id', 'strategy', 'plan',
        'owner', 'due_date', 'status', 'progress_percent',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }
}
