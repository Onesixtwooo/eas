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

class AdminAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_attendance_subject_instructor_and_reason_analytics(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $studentUser = User::factory()->create(['role' => 'student', 'name' => 'Risk Student', 'is_active' => true]);
        $course = Course::create(['code' => 'BSIT', 'name' => 'Information Technology']);
        $section = Section::create(['course_id' => $course->id, 'name' => 'A', 'year_level' => 1, 'is_active' => true]);
        $student = Student::create(['user_id' => $studentUser->id, 'student_number' => '26-7001', 'course_id' => $course->id, 'section_id' => $section->id, 'year_level' => 1]);
        $faculty = Faculty::create(['name' => 'Analytics Instructor']);
        $subject = Subject::create(['code' => 'ANA101', 'name' => 'Analytics Subject', 'course_id' => $course->id, 'year_level' => 1, 'semester' => 1]);
        $academicYear = AcademicYear::create(['name' => '2026-2027', 'is_current' => true]);
        $semester = Semester::create(['name' => 'First Semester', 'is_current' => true]);
        $reason = ReasonCategory::create(['name' => 'Illness', 'is_active' => true]);

        foreach ([
            ['date' => '2026-11-18', 'type' => 'absent', 'status' => 'approved'],
            ['date' => '2026-11-19', 'type' => 'late', 'status' => 'completed'],
        ] as $index => $data) {
            ExcuseRequest::create([
                'student_id' => $student->id,
                'subject_id' => $subject->id,
                'facilitator_id' => $faculty->id,
                'academic_year_id' => $academicYear->id,
                'semester_id' => $semester->id,
                'absence_date' => $data['date'],
                'attendance_type' => $data['type'],
                'reason_category_id' => $reason->id,
                'explanation' => 'A sufficiently detailed analytics test explanation.',
                'status' => $data['status'],
                'submitted_at' => $data['date'].' 08:00:00',
                'approved_at' => '2026-11-19 09:00:00',
                'completed_at' => $index ? '2026-11-19 11:00:00' : null,
                'reported_year_level' => 1,
                'reported_section_id' => $section->id,
                'reported_section_name' => 'A',
                'reported_course_code' => 'BSIT',
            ]);
        }

        $this->actingAs($admin)->get(route('admin.analytics.index', ['risk_threshold' => 2]))
            ->assertOk()
            ->assertSee('Attendance Risk')
            ->assertSee('Risk Student')
            ->assertSee('At risk')
            ->assertSee('ANA101')
            ->assertSee('Analytics Instructor')
            ->assertSee('Illness');
    }

    public function test_students_cannot_access_admin_analytics(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $this->actingAs($student)->get(route('admin.analytics.index'))->assertForbidden();
    }
}
