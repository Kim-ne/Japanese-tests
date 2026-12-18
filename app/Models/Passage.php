<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Passage extends Model
{
    protected $fillable = [
        'exam_id',
        'part_id',
        'content',
        'image_path',
        'audio_path',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(ExamPart::class, 'part_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'passage_id');
    }
}
