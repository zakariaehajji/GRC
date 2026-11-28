<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EngagementStakeholder extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'engagement_id',
        'client_id',
        'name',
        'role',
        'email',
        'telephone',
        'organization',
        'notes',
    ];

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(Engagement::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
