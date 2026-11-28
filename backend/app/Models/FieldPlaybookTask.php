<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;

class FieldPlaybookTask extends Model
{
    use HasUuid;

    protected $fillable = [
        'code', 'day_number', 'field_role', 'title', 'module_target', 'objective', 'method',
        'checklist', 'expected_proofs', 'system_inputs', 'estimated_minutes', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'expected_proofs' => 'array',
            'system_inputs' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
