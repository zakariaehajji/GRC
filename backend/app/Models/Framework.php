<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Framework extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'description', 'publisher', 'is_licensed_content',
    ];

    protected function casts(): array
    {
        return ['is_licensed_content' => 'boolean'];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(FrameworkVersion::class);
    }
}
