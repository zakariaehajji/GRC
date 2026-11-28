<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FrameworkVersion extends Model
{
    use HasUuid;

    protected $fillable = [
        'framework_id', 'version', 'published_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function framework(): BelongsTo
    {
        return $this->belongsTo(Framework::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(FrameworkDomain::class)->orderBy('sort_order');
    }

    public function controls(): HasMany
    {
        return $this->hasMany(Control::class)->orderBy('reference');
    }
}
