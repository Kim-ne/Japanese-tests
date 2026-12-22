<?php

namespace App\Models;

use App\Enums\BookSkill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'level_id',
        'code',
        'title',
        'skill',
        'sort_order',
    ];

    protected $casts = [
        'skill' => BookSkill::class,
    ];

    public function scopeWithProgressCounts(Builder $query, ?int $userId): Builder
    {
        return $query->withCount('lessons')
            ->when($userId !== null, fn (Builder $books) => $books->withCount([
                'lessons as completed_lessons_count' => fn (Builder $lessons) => $lessons->completedBy($userId),
            ]));
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class, 'level_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'book_id');
    }
}
