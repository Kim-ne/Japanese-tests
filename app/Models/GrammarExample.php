<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GrammarExample extends Model
{
    protected $fillable = [
        'grammar_point_id',
        'jp_text',
        'reading',
        'meaning_vi',
        'sort_order',
    ];

    public function grammarPoint(): BelongsTo
    {
        return $this->belongsTo(GrammarPoint::class, 'grammar_point_id');
    }
}
