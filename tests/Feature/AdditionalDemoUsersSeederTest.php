<?php

namespace Tests\Feature;

use App\Models\ExcuseRequest;
use App\Models\Semester;
use Database\Seeders\AcademicPeriodSeeder;
use Database\Seeders\AdditionalDemoUsersSeeder;
use Database\Seeders\BsitFacultySubjectSeeder;
use Database\Seeders\ReasonCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdditionalDemoUsersSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_request_and_enrollments_use_the_second_semester_period(): void
    {
        $this->seed([
            BsitFacultySubjectSeeder::class,
            ReasonCategorySeeder::class,
            AcademicPeriodSeeder::class,
            AdditionalDemoUsersSeeder::class,
        ]);

        $request = ExcuseRequest::where('reference_number', 'b872c3f4-7a6b-4f72-9a1e-202611250001')
            ->with('subject')
            ->firstOrFail();
        $secondSemester = Semester::where('name', 'Second Semester')->firstOrFail();

        $this->assertSame(2, $request->subject->semester);
        $this->assertSame($secondSemester->id, $request->semester_id);
        $this->assertSame(10, DB::table('student_subject')
            ->where('academic_year_id', $request->academic_year_id)
            ->where('semester_id', $secondSemester->id)
            ->count());
    }
}
