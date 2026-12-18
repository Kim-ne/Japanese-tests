<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Level extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'sort_order',
    ];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'level_id');
    }

    public function examTemplates(): HasMany
    {
        return $this->hasMany(ExamTemplate::class, 'level_id');
    }
}
