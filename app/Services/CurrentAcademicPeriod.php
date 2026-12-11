<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Validation\ValidationException;

class CurrentAcademicPeriod
{
    public function get(): array
    {
        return [
            AcademicYear::where('is_current', true)->first(),
            Semester::where('is_current', true)->first(),
        ];
    }

    public function requireConfigured(): array
    {
        [$academicYear, $semester] = $this->get();
        if (! $academicYear || ! $semester) {
            throw ValidationException::withMessages([
                'academic_period' => 'The current academic year and semester have not been configured. Please contact the administrator.',
            ]);
        }

        return [$academicYear, $semester];
    }
}
