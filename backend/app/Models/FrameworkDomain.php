<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FrameworkDomain extends Model
{
    use HasUuid;

    protected $fillable = [
        'framework_version_id', 'code', 'name', 'description', 'sort_order',
    ];

    public function version(): BelongsTo
    {
        return $this->belongsTo(FrameworkVersion::class, 'framework_version_id');
    }

    public function controls(): HasMany
    {
        return $this->hasMany(Control::class);
    }
}
