<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttemptGroupScore extends Model
{
    protected $fillable = [
        'attempt_id',
        'score_group_id',
        'earned_points',
        'total_points',
        'scaled_score',
        'passed_group',
    ];

    protected $casts = [
        'passed_group' => 'boolean',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'attempt_id');
    }

    public function scoreGroup(): BelongsTo
    {
        return $this->belongsTo(TemplateScoreGroup::class, 'score_group_id');
    }
}
