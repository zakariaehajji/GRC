<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaturityModel extends Model
{
    use HasUuid;

    protected $fillable = ['name', 'code', 'description'];

    public function domains(): HasMany
    {
        return $this->hasMany(MaturityDomain::class)->orderBy('sort_order');
    }
}
