<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FieldTaskProof extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'field_task_id', 'engagement_id', 'uploaded_by', 'evidence_id', 'label',
        'disk', 'path', 'original_filename', 'mime_type', 'size_bytes', 'file_hash', 'notes',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(FieldTask::class, 'field_task_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
