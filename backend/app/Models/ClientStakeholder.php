<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientStakeholder extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'client_id',
        'name',
        'role',
        'email',
        'telephone',
        'organization',
        'department',
        'notes',
    ];
}
