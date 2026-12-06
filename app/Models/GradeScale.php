<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class GradeScale extends Model
{
    use LogsActivity;

    protected $fillable = [
        'letter',
        'label',
        'min_score',
        'max_score',
        'grade_point',
        'is_active',
    ];

    protected $casts = [
        'min_score' => 'decimal:2',
        'max_score' => 'decimal:2',
        'grade_point' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public static function findForScore(float $score): ?self
    {
        return self::query()
            ->where('is_active', true)
            ->where('min_score', '<=', $score)
            ->where('max_score', '>=', $score)
            ->orderByDesc('min_score')
            ->first();
    }
}
