<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'level_id',
        'name',
        'total_score',
        'pass_total_score',
    ];

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class, 'level_id');
    }

    public function scoreGroups(): HasMany
    {
        return $this->hasMany(TemplateScoreGroup::class, 'template_id');
    }

    public function examSections(): HasMany
    {
        return $this->hasMany(ExamSection::class, 'template_id');
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class, 'template_id');
    }
}
