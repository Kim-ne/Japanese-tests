<?php

namespace App\Enums;

enum BookSkill: string
{
    case Grammar = 'grammar';
    case Vocab = 'vocab';
    case Kanji = 'kanji';
    case Mixed = 'mixed';
}
