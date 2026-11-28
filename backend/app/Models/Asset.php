<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id',
        'engagement_id',
        'reference',
        'name',
        'category',
        'asset_type_id',
        'description',
        'manufacturer',
        'model',
        'operating_system',
        'ip_address',
        'location',
        'owner_name',
        'department',
        'criticality',
        'confidentiality',
        'integrity',
        'availability',
        'data_classification',
        'lifecycle_status',
        'notes',
    ];
}
