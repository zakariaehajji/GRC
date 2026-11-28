<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class DiscoveryRecord extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id',
        'engagement_id',
        'section',
        'title',
        'content',
        'completion_percent',
        'status',
        'updated_by',
    ];
}
