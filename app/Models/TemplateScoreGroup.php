<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplateScoreGroup extends Model
{
    protected $fillable = [
        'template_id',
        'code',
        'name',
        'max_score',
        'min_score',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(ExamTemplate::class, 'template_id');
    }

    public function examParts(): HasMany
    {
        return $this->hasMany(ExamPart::class, 'score_group_id');
    }

    public function groupScores(): HasMany
    {
        return $this->hasMany(AttemptGroupScore::class, 'score_group_id');
    }
}
