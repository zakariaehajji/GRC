<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Policy extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id', 'engagement_id', 'title', 'reference', 'category', 'owner_name',
        'approval_authority', 'effective_date', 'review_date', 'status', 'associated_frameworks',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'review_date' => 'date',
            'associated_frameworks' => 'array',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PolicyVersion::class);
    }
}
