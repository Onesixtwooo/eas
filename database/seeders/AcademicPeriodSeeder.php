<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AcademicPeriodSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $hasCurrentAcademicYear = AcademicYear::where('is_current', true)->exists();
            if (! $hasCurrentAcademicYear) {
                AcademicYear::query()->update(['is_current' => false]);
                AcademicYear::updateOrCreate(['name' => '2026-2027'], ['is_current' => true]);
            }

            $hasCurrentSemester = Semester::where('is_current', true)->exists();
            foreach (Semester::LABELS as $label) {
                Semester::firstOrCreate(['name' => $label], ['is_current' => false]);
            }
            if (! $hasCurrentSemester) {
                Semester::where('name', Semester::LABELS[1])->firstOrFail()->update(['is_current' => true]);
            }
        });
    }
}
