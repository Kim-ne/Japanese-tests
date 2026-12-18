<?php

namespace App\Models;

use App\Enums\KanjiReadingType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KanjiReading extends Model
{
    protected $fillable = [
        'kanji_id',
        'type',
        'reading',
        'sort_order',
    ];

    protected $casts = [
        'type' => KanjiReadingType::class,
    ];

    public function kanji(): BelongsTo
    {
        return $this->belongsTo(Kanji::class, 'kanji_id');
    }
}
