<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSection extends Model
{
    protected $fillable = [
        'template_id',
        'name',
        'duration_min',
        'has_audio',
        'sort_order',
    ];

    protected $casts = [
        'has_audio' => 'boolean',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(ExamTemplate::class, 'template_id');
    }

    public function examParts(): HasMany
    {
        return $this->hasMany(ExamPart::class, 'section_id');
    }

    public function attemptSections(): HasMany
    {
        return $this->hasMany(AttemptSection::class, 'section_id');
    }
}
