<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    public const LABELS = [1 => 'First Semester', 2 => 'Second Semester', 3 => 'Midyear'];

    protected $guarded = [];

    protected $casts = ['is_current' => 'boolean'];

    public function number(): int
    {
        return match (strtolower(trim($this->name))) {
            'second', 'second semester', '2nd semester' => 2,
            'midyear', 'mid-year', 'mid year' => 3,
            default => 1,
        };
    }

    public static function currentNumber(): int
    {
        return static::where('is_current', true)->first()?->number() ?? 1;
    }
}
