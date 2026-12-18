<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamPart extends Model
{
    protected $fillable = [
        'section_id',
        'score_group_id',
        'mondai_no',
        'type',
        'instruction',
        'sort_order',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(ExamSection::class, 'section_id');
    }

    public function scoreGroup(): BelongsTo
    {
        return $this->belongsTo(TemplateScoreGroup::class, 'score_group_id');
    }

    public function passages(): HasMany
    {
        return $this->hasMany(Passage::class, 'part_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'part_id');
    }
}
