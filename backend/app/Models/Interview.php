<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Interview extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id', 'engagement_id', 'title', 'interviewee_name', 'interviewee_role',
        'department', 'interviewed_at', 'mode', 'interviewer_id', 'status',
    ];

    protected function casts(): array
    {
        return ['interviewed_at' => 'datetime'];
    }

    public function notes(): HasMany
    {
        return $this->hasMany(InterviewNote::class);
    }
}
