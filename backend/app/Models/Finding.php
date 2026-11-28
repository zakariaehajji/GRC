<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Finding extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id', 'engagement_id', 'audit_id', 'reference', 'title', 'finding_type',
        'description', 'criteria', 'condition', 'cause', 'consequence', 'risk_id',
        'severity', 'recommendation', 'responsible_department', 'status',
    ];
}
