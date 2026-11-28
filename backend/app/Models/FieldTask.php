<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FieldTask extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'engagement_id', 'playbook_task_id', 'assigned_user_id', 'field_role', 'day_number',
        'code', 'title', 'module_target', 'objective', 'method', 'checklist', 'expected_proofs',
        'system_inputs', 'estimated_minutes', 'status', 'started_at', 'completed_at',
        'completion_notes', 'checklist_progress',
    ];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'expected_proofs' => 'array',
            'system_inputs' => 'array',
            'checklist_progress' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(Engagement::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(FieldTaskProof::class);
    }
}
