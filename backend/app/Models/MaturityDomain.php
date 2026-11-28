<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaturityDomain extends Model
{
    use HasUuid;

    protected $fillable = [
        'maturity_model_id', 'name', 'code', 'sort_order',
    ];

    public function model(): BelongsTo
    {
        return $this->belongsTo(MaturityModel::class, 'maturity_model_id');
    }
}
