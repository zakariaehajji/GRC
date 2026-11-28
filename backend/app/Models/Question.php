<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasUuid;

    protected $fillable = [
        'question_section_id', 'code', 'prompt', 'answer_type', 'is_mandatory',
        'weight', 'risk_relevant', 'framework_reference', 'conditions', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'risk_relevant' => 'boolean',
            'weight' => 'decimal:2',
            'conditions' => 'array',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(QuestionSection::class, 'question_section_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }
}
