<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Control extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'framework_version_id', 'framework_domain_id', 'parent_control_id', 'reference',
        'title', 'description', 'control_type', 'applicability_criteria',
        'assessment_guidance', 'source_reference',
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(FrameworkDomain::class, 'framework_domain_id');
    }
}
