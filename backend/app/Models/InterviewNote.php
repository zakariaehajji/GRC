<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InterviewNote extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'interview_id', 'client_id', 'engagement_id', 'content', 'author_id',
    ];
}
