<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KanjiWord extends Model
{
    protected $fillable = [
        'kanji_id',
        'word',
        'reading',
        'meaning_vi',
    ];

    public function kanji(): BelongsTo
    {
        return $this->belongsTo(Kanji::class, 'kanji_id');
    }
}
