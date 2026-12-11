<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\ExcuseRequest;
use App\Models\Faculty;
use App\Models\ReasonCategory;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStudentRequestHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_groups_saved_periods_in_order_across_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $studentUser = User::factory()->create(['role' => 'student']);
        $course = Course::create(['code' => 'BSIT', 'name' => 'BS Information Technology']);
        $section = Section::create(['course_id' => $course->id, 'name' => 'A', 'year_level' => 1]);
        $student = Student::create([
            'user_id' => $studentUser->id, 'student_number' => '2026-1001',
            'course_id' => $course->id, 'section_id' => $section->id, 'year_level' => 1,
        ]);
        $faculty = Faculty::create(['name' => 'Instructor']);
        $subject = Subject::create(['code' => 'S101', 'name' => 'Subject', 'course_id' => $course->id]);
        $year = AcademicYear::create(['name' => '2026-2027', 'is_current' => true]);
        $oldYear = AcademicYear::create(['name' => '2025-2026', 'is_current' => false]);
        // The active semester must not override each request's saved semester.
        $first = Semester::create(['name' => 'First Semester', 'is_current' => true]);
        $second = Semester::create(['name' => 'Second Semester', 'is_current' => false]);
        $reason = ReasonCategory::create(['name' => 'Illness', 'is_active' => true]);

        $this->actingAs($admin)->get(route('admin.students.show', $student))
            ->assertOk()->assertSee('This student has no excuse requests.');

        $createRequest = fn ($academicYear, $semester, $reference) => ExcuseRequest::create([
            'student_id' => $student->id, 'subject_id' => $subject->id,
            'facilitator_id' => $faculty->id, 'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id, 'reason_category_id' => $reason->id,
            'reference_number' => $reference, 'absence_date' => today(),
            'explanation' => 'Unable to attend due to illness.',
            'status' => 'submitted', 'submitted_at' => now(),
        ]);

        for ($i = 1; $i <= 16; $i++) {
            $createRequest($year, $second, "SECOND-{$i}");
        }
        // Insert earlier periods last to ensure submission order does not mix groups.
        $createRequest($oldYear, $second, 'OLD-SECOND');
        $createRequest($year, $first, 'FIRST-1');
        $createRequest($year, $first, 'FIRST-2');

        $this->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSee('19 total')
            ->assertSee('2026-2027 &mdash; Second Semester', false)
            ->assertDontSee('FIRST-1')
            ->assertDontSee('OLD-SECOND')
            ->assertSee('request_page=2#request-history', false)
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 19 && $requests->count() === 15)
            ->assertViewHas('requestGroups', fn ($groups) => $groups->count() === 1);

        $this->get(route('admin.students.show', ['student' => $student, 'request_page' => 2]))
            ->assertOk()
            ->assertSeeInOrder([
                '2026-2027 &mdash; Second Semester', 'SECOND-1',
                '2026-2027 &mdash; First Semester', 'FIRST-2', 'FIRST-1',
                '2025-2026 &mdash; Second Semester', 'OLD-SECOND',
            ], false)
            ->assertViewHas('requestGroups', fn ($groups) => $groups->map->count()->values()->all() === [1, 2, 1]);
    }
}
