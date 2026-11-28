<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id', 'engagement_id', 'reference', 'name', 'description', 'category',
        'source', 'collection_method', 'collection_date', 'uploaded_by',
        'confidentiality_level', 'review_status', 'review_date', 'expiry_date', 'tags',
    ];

    protected function casts(): array
    {
        return [
            'collection_date' => 'date',
            'review_date' => 'date',
            'expiry_date' => 'date',
            'tags' => 'array',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }
}
