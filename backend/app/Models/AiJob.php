<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class AiJob extends Model
{
    use HasUuid;

    protected $fillable = [
        'client_id', 'engagement_id', 'job_type', 'status',
        'input_payload', 'output_payload', 'error_message', 'requested_by',
    ];

    protected function casts(): array
    {
        return [
            'input_payload' => 'array',
            'output_payload' => 'array',
        ];
    }
}
