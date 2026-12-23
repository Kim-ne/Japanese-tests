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
    public const N5_MINNA_BOOK_CODES = [
        'vocab' => 'study_n5_minna_vocab',
        'grammar' => 'study_n5_minna_grammar',
        'kanji' => 'study_n5_minna_kanji',
    ];

    use HasFactory;

    public const N4_MINNA_BOOK_CODES = [
        'vocab' => 'study_n4_minna_vocab',
        'grammar' => 'study_n4_minna_grammar',
        'kanji' => 'study_n4_minna_kanji',
    ];

    public const N3_SOMATOME_VOCAB = 'study_n3_somatome_vocab';

    public const N3_COURSE_BOOK_CODES = [
        'vocab' => 'study_n3_course_vocab',
        'grammar' => 'study_n3_course_grammar',
        'kanji' => 'study_n3_course_kanji',
    ];

    public const N2_COURSE_BOOK_CODES = [
        'vocab' => 'study_n2_course_vocab',
        'grammar' => 'study_n2_course_grammar',
        'kanji' => 'study_n2_course_kanji',
    ];

    public const N1_COURSE_BOOK_CODES = [
        'vocab' => 'study_n1_course_vocab',
        'grammar' => 'study_n1_course_grammar',
        'kanji' => 'study_n1_course_kanji',
    ];

    public static function minnaBookCodes(string $level): array
    {
        return match ($level) {
            'N5' => self::N5_MINNA_BOOK_CODES,
            'N4' => self::N4_MINNA_BOOK_CODES,
            'N3' => self::N3_COURSE_BOOK_CODES,
            'N2' => self::N2_COURSE_BOOK_CODES,
            'N1' => self::N1_COURSE_BOOK_CODES,
            default => [],
        };
    }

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
