<?php

namespace App\Models;

use App\Enums\KanjiReadingType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kanji extends Model
{
    protected $fillable = [
        'lesson_id',
        'character',
        'han_viet',
        'meaning_vi',
        'stroke_count',
        'sort_order',
    ];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

    public function readings(): HasMany
    {
        return $this->hasMany(KanjiReading::class, 'kanji_id');
    }

    public function words(): HasMany
    {
        return $this->hasMany(KanjiWord::class, 'kanji_id');
    }

    protected function onReadings(): Attribute
    {
        return Attribute::get(fn () => $this->readings->where('type', KanjiReadingType::On)->values());
    }

    protected function kunReadings(): Attribute
    {
        return Attribute::get(fn () => $this->readings->where('type', KanjiReadingType::Kun)->values());
    }
}
