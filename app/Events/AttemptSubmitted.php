<?php

namespace App\Events;

final readonly class AttemptSubmitted
{
    public function __construct(public int $attemptId) {}
}
