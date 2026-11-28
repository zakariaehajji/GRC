<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Audit extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id', 'engagement_id', 'reference', 'title', 'objectives', 'scope',
        'criteria', 'status', 'planned_start', 'planned_end', 'lead_auditor_id',
    ];

    protected function casts(): array
    {
        return [
            'planned_start' => 'date',
            'planned_end' => 'date',
        ];
    }
}
