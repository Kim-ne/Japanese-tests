<?php

namespace App\Models;

use App\Enums\AttemptSectionClosedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttemptSection extends Model
{
    protected $fillable = [
        'attempt_id',
        'section_id',
        'started_at',
        'expires_at',
        'submitted_at',
        'closed_by',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'submitted_at' => 'datetime',
        'closed_by' => AttemptSectionClosedBy::class,
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'attempt_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(ExamSection::class, 'section_id');
    }
}
