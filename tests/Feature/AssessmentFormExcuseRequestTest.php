<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\InstructorAssignment;
use App\Models\ReasonCategory;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentFormExcuseRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_without_current_assessment_form_cannot_create_or_store_a_request(): void
    {
        [$user, $student, $subject, $reason] = $this->requestFixtures();

        $this->actingAs($user)->get(route('requests.create'))
            ->assertRedirect(route('profile'))
            ->assertSessionHas('error');

        $this->post(route('requests.store'), $this->validPayload($subject, $reason))
            ->assertSessionHasErrors('assessment_form');

        $this->assertDatabaseCount('excuse_requests', 0);
    }

    public function test_attached_pending_assessment_form_allows_student_to_request_an_excuse_slip(): void
    {
        [$user, $student, $subject, $reason, $academicYear, $semester] = $this->requestFixtures();
        $student->assessmentForms()->create([
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'path' => 'student-assessment-forms/test.png',
            'original_name' => 'assessment-form.png',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('requests.create'))->assertOk();
        $this->post(route('requests.store'), $this->validPayload($subject, $reason))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('excuse_requests', [
            'student_id' => $student->id,
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
        ]);
    }

    private function requestFixtures(): array
    {
        $academicYear = AcademicYear::create(['name' => '2026-2027', 'is_current' => true]);
        $semester = Semester::create(['name' => 'First Semester', 'is_current' => true]);
        $course = Course::create(['code' => 'BSIT', 'name' => 'Information Technology']);
        $section = Section::create(['course_id' => $course->id, 'name' => 'A', 'year_level' => 1, 'is_active' => true]);
        $user = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $student = Student::create([
            'user_id' => $user->id,
            'student_number' => '26-9001',
            'course_id' => $course->id,
            'section_id' => $section->id,
            'year_level' => 1,
        ]);
        $subject = Subject::create([
            'code' => 'PF101',
            'name' => 'Programming Fundamentals',
            'course_id' => $course->id,
            'year_level' => 1,
            'semester' => 1,
        ]);
        $facultyUser = User::factory()->create(['role' => 'faculty', 'is_active' => true]);
        $faculty = Faculty::create(['user_id' => $facultyUser->id, 'name' => 'Test Instructor']);
        InstructorAssignment::create([
            'faculty_id' => $faculty->id,
            'course_id' => $course->id,
            'subject_id' => $subject->id,
            'section_id' => $section->id,
            'year_level' => 1,
            'is_active' => true,
        ]);
        $reason = ReasonCategory::create(['name' => 'Illness', 'is_active' => true]);

        return [$user, $student, $subject, $reason, $academicYear, $semester];
    }

    private function validPayload(Subject $subject, ReasonCategory $reason): array
    {
        return [
            'attendance_type' => 'absent',
            'absence_date' => today()->toDateString(),
            'subject_ids' => [$subject->id],
            'reason_category_id' => $reason->id,
            'explanation' => 'I was unable to attend class because I was sick that day.',
            'declaration' => '1',
            'intent' => 'submit',
        ];
    }
}
