<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'book_id',
        'number',
        'title',
        'sort_order',
    ];

    public function scopeCompletedBy(Builder $query, int $userId): Builder
    {
        return $query->whereHas('lessonProgress', fn (Builder $progress) => $progress->where('user_id', $userId));
    }

    public function scopeWithCompletionStatus(Builder $query, ?int $userId): Builder
    {
        return $query->when($userId !== null, fn (Builder $lessons) => $lessons->withExists([
            'lessonProgress as is_completed' => fn (Builder $progress) => $progress->where('user_id', $userId),
        ]));
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'book_id');
    }

    public function grammarPoints(): HasMany
    {
        return $this->hasMany(GrammarPoint::class, 'lesson_id');
    }

    public function vocabularies(): HasMany
    {
        return $this->hasMany(Vocabulary::class, 'lesson_id');
    }

    public function kanjis(): HasMany
    {
        return $this->hasMany(Kanji::class, 'lesson_id');
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class, 'lesson_id');
    }
}
