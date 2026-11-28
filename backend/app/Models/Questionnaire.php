<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Questionnaire extends Model
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'category', 'description', 'is_template',
    ];

    protected function casts(): array
    {
        return ['is_template' => 'boolean'];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(QuestionnaireVersion::class);
    }
}
