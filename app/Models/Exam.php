<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use HasFactory;

    protected $fillable = [
        'template_id',
        'title',
        'description',
        'is_published',
        'source_note',
    ];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(ExamTemplate::class, 'template_id');
    }

    public function passages(): HasMany
    {
        return $this->hasMany(Passage::class, 'exam_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'exam_id');
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class, 'exam_id');
    }
}
