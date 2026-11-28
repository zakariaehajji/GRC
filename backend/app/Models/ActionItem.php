<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActionItem extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'actions';

    protected $fillable = [
        'client_id', 'engagement_id', 'finding_id', 'reference', 'title', 'description',
        'responsible_person', 'department', 'priority', 'start_date', 'due_date',
        'estimated_budget', 'status', 'progress_percentage', 'validation_result',
        'completion_evidence',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date' => 'date',
            'estimated_budget' => 'decimal:2',
        ];
    }
}
