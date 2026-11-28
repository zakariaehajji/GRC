<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class ReportSnapshot extends Model
{
    use HasUuid;

    protected $fillable = [
        'report_id', 'payload', 'checksum', 'is_immutable',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'is_immutable' => 'boolean',
        ];
    }
}
