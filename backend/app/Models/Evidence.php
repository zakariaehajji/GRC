<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Evidence extends Model
{
    use HasUuid, SoftDeletes;

    protected $table = 'evidence';

    protected $fillable = [
        'document_id', 'client_id', 'engagement_id', 'title', 'summary', 'status',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
