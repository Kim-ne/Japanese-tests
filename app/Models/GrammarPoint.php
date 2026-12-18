<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrammarPoint extends Model
{
    protected $fillable = [
        'lesson_id',
        'pattern',
        'meaning_vi',
        'connection',
        'note',
        'sort_order',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

    public function grammarExamples(): HasMany
    {
        return $this->hasMany(GrammarExample::class, 'grammar_point_id');
    }
}
