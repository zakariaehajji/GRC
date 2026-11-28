<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Report extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id', 'engagement_id', 'report_template_id', 'reference', 'title', 'format',
        'classification', 'version', 'status', 'author_id', 'reviewer_name', 'issue_date',
        'storage_path', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'metadata' => 'array',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ReportTemplate::class, 'report_template_id');
    }
}
