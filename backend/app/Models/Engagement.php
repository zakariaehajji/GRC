<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Engagement extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    public const STATUSES = [
        'draft',
        'planning',
        'in_progress',
        'under_review',
        'awaiting_client_validation',
        'completed',
        'archived',
    ];

    protected $fillable = [
        'client_id',
        'reference',
        'title',
        'engagement_type',
        'description',
        'objectives',
        'scope',
        'exclusions',
        'start_date',
        'expected_end_date',
        'actual_end_date',
        'consultant_id',
        'methodology',
        'selected_frameworks',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expected_end_date' => 'date',
            'actual_end_date' => 'date',
            'selected_frameworks' => 'array',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function consultant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consultant_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function stakeholders(): HasMany
    {
        return $this->hasMany(EngagementStakeholder::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(EngagementMilestone::class)->orderBy('sort_order');
    }
}
