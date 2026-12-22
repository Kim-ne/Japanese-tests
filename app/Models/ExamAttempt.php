<?php

namespace App\Models;

use App\Enums\ExamAttemptStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExamAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'exam_id',
        'status',
        'started_at',
        'submitted_at',
        'total_score',
        'passed',
        'has_full_structure',
    ];

    protected $casts = [
        'status' => ExamAttemptStatus::class,
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
        'passed' => 'boolean',
        'has_full_structure' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    public function attemptSections(): HasMany
    {
        return $this->hasMany(AttemptSection::class, 'attempt_id');
    }

    public function activeSection(): HasOne
    {
        return $this->hasOne(AttemptSection::class, 'attempt_id')->whereNull('submitted_at');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class, 'attempt_id');
    }

    public function groupScores(): HasMany
    {
        return $this->hasMany(AttemptGroupScore::class, 'attempt_id');
    }
}
