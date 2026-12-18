<?php

namespace App\Enums;

enum AttemptSectionClosedBy: string
{
    case User = 'user';
    case Timeout = 'timeout';
}
