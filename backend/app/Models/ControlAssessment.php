<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ControlAssessment extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id', 'engagement_id', 'control_id', 'is_applicable', 'implementation_status',
        'implementation_percentage', 'assessment_notes', 'gap_description', 'assessor_id',
        'assessment_date', 'validation_status',
    ];

    protected function casts(): array
    {
        return [
            'is_applicable' => 'boolean',
            'assessment_date' => 'date',
        ];
    }

    public function control(): BelongsTo
    {
        return $this->belongsTo(Control::class);
    }
}
