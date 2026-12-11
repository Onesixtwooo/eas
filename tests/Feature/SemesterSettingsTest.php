<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\ExcuseRequest;
use App\Models\Faculty;
use App\Models\InstructorAssignment;
use App\Models\ReasonCategory;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SemesterSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_set_academic_year_and_toggle_maintenance_mode(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        Semester::create(['name' => 'First Semester', 'is_current' => true]);
        AcademicYear::create(['name' => '2025-2026', 'is_current' => true]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'semester' => 2, 'academic_year' => '2026-2027',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_years', ['name' => '2026-2027', 'is_current' => true]);
        $this->assertDatabaseHas('semesters', ['name' => 'Second Semester', 'is_current' => true]);

        $this->actingAs($admin)->put(route('admin.settings.update'), ['maintenance_mode' => 1])->assertSessionHasNoErrors();
        $this->assertSame('1', SystemSetting::valueFor('maintenance_mode'));
        $this->actingAs($student)->get(route('dashboard'))->assertStatus(503)->assertSee('offline');
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk();
    }

    public function test_admin_can_switch_both_ways_and_the_current_semester_is_displayed(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $first = Semester::create(['name' => 'First Semester', 'is_current' => true]);

        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('Current semester: First Semester');
        foreach ([2, 1, 2] as $number) {
            $this->put(route('admin.settings.update'), ['semester' => $number])
                ->assertSessionHasNoErrors()->assertRedirect(route('admin.settings.edit'));
            $this->assertSame(1, Semester::where('is_current', true)->count());
            $this->assertSame($number, Semester::currentNumber());
            $this->get(route('admin.subjects.index'))->assertOk()->assertViewHas('semester', $number)
                ->assertSee('Current semester: '.Semester::LABELS[$number]);
        }
        $this->assertDatabaseCount('semesters', 2);
        $this->assertDatabaseHas('semesters', ['id' => $first->id, 'name' => 'First Semester']);
    }

    public function test_invalid_semester_does_not_change_the_active_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        Semester::create(['name' => 'First Semester', 'is_current' => true]);
        $this->actingAs($admin)->put(route('admin.settings.update'), ['semester' => 4])->assertSessionHasErrors('semester');
        $this->assertSame(1, Semester::currentNumber());
    }

    public function test_academic_year_must_use_consecutive_years(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        AcademicYear::create(['name' => '2026-2027', 'is_current' => true]);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'academic_year' => '2026-2028',
        ])->assertSessionHasErrors('academic_year');

        $this->assertDatabaseHas('academic_years', ['name' => '2026-2027', 'is_current' => true]);
        $this->assertDatabaseMissing('academic_years', ['name' => '2026-2028']);
    }

    public function test_database_rejects_more_than_one_current_semester(): void
    {
        Semester::create(['name' => 'First Semester', 'is_current' => true]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        Semester::create(['name' => 'Second Semester', 'is_current' => true]);
    }

    public function test_only_admin_can_access_or_change_settings(): void
    {
        $this->get(route('admin.settings.edit'))->assertRedirect(route('login'));
        foreach (['program_head', 'faculty', 'adviser', 'student'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($user)->get(route('admin.settings.edit'))->assertForbidden();
            $this->put(route('admin.settings.update'), ['semester' => 2])->assertForbidden();
        }
        $this->assertDatabaseCount('semesters', 0);
    }

    public function test_switching_filters_new_requests_and_preserves_previous_requests_and_subjects(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $course = Course::create(['code' => 'BSIT', 'name' => 'Information Technology']);
        $section = Section::create(['course_id' => $course->id, 'name' => 'A', 'year_level' => 1, 'is_active' => true]);
        $student = Student::create(['user_id' => $user->id, 'student_number' => 'SEM-001', 'course_id' => $course->id, 'section_id' => $section->id, 'year_level' => 1]);
        $faculty = Faculty::create(['user_id' => User::factory()->create(['role' => 'faculty', 'is_active' => true])->id, 'employee_number' => 'SEM-FAC']);
        $subjects = [];
        foreach ([1, 2] as $number) {
            $subjects[$number] = Subject::create(['code' => 'SEM'.$number, 'name' => 'Semester '.$number.' Subject', 'course_id' => $course->id, 'year_level' => 1, 'semester' => $number]);
            InstructorAssignment::create(['faculty_id' => $faculty->id, 'subject_id' => $subjects[$number]->id, 'course_id' => $course->id, 'year_level' => 1, 'is_active' => true]);
        }
        AcademicYear::create(['name' => '2026-2027', 'is_current' => true]);
        $first = Semester::create(['name' => 'First Semester', 'is_current' => true]);
        $second = Semester::create(['name' => 'Second Semester', 'is_current' => false]);
        foreach ([$first, $second] as $semester) {
            $student->assessmentForms()->create([
                'academic_year_id' => AcademicYear::where('is_current', true)->value('id'),
                'semester_id' => $semester->id,
                'path' => 'student-assessment-forms/semester-'.$semester->id.'.png',
                'original_name' => 'assessment-form.png',
                'status' => 'pending',
            ]);
        }
        $reason = ReasonCategory::create(['name' => 'Illness', 'is_active' => true]);
        $payload = ['absence_date' => today()->toDateString(), 'reason_category_id' => $reason->id,
            'explanation' => 'I could not attend classes because I was ill.', 'declaration' => '1', 'intent' => 'submit'];

        $this->actingAs($user)->get(route('requests.create'))->assertOk()
            ->assertSee($subjects[1]->name)->assertDontSee($subjects[2]->name);
        $this->post(route('requests.store'), $payload + ['subject_ids' => [$subjects[1]->id]])->assertSessionHasNoErrors();
        $oldRequest = ExcuseRequest::where('student_id', $student->id)->firstOrFail();

        $this->actingAs($admin)->put(route('admin.settings.update'), ['semester' => 2])->assertSessionHasNoErrors();
        $this->actingAs($user)->get(route('requests.create'))->assertOk()
            ->assertSee($subjects[2]->name)->assertDontSee($subjects[1]->name);
        $this->post(route('requests.store'), $payload + ['subject_ids' => [$subjects[1]->id]])->assertSessionHasErrors('subject_ids');
        $this->post(route('requests.store'), $payload + ['subject_ids' => [$subjects[2]->id]])->assertSessionHasNoErrors();
        $newRequest = ExcuseRequest::whereKeyNot($oldRequest->id)->firstOrFail();
        $this->assertSame($first->id, $oldRequest->fresh()->semester_id);
        $this->assertSame(Semester::where('is_current', true)->value('id'), $newRequest->semester_id);
        $this->get(route('requests.edit', $oldRequest))->assertOk()
            ->assertViewHas('assignments', fn ($assignments) => $assignments->pluck('subject_id')->all() === [$subjects[1]->id]);
        $this->assertDatabaseCount('subjects', 2);
        $this->assertDatabaseCount('instructor_assignments', 2);
    }

    public function test_second_semester_irregular_enrollment_does_not_replace_first_semester_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $studentUser = User::factory()->create([
            'role' => 'student', 'is_active' => true, 'name' => 'Irregular Student',
        ]);
        $course = Course::create(['code' => 'BSIT', 'name' => 'Information Technology']);
        $section = Section::create([
            'course_id' => $course->id, 'name' => 'A', 'year_level' => 1, 'is_active' => true,
        ]);
        $student = Student::create([
            'user_id' => $studentUser->id, 'student_number' => 'IRR-001',
            'student_type' => 'irregular', 'address' => 'Test Address',
            'course_id' => $course->id, 'section_id' => $section->id, 'year_level' => 1,
        ]);
        $year = AcademicYear::create(['name' => '2026-2027', 'is_current' => true]);
        $first = Semester::create(['name' => 'First Semester', 'is_current' => true]);
        $second = Semester::create(['name' => 'Second Semester', 'is_current' => false]);
        $firstSubject = Subject::create([
            'code' => 'IRR101', 'name' => 'First Subject', 'course_id' => $course->id,
            'year_level' => 1, 'semester' => 1, 'is_active' => true,
        ]);
        $secondSubject = Subject::create([
            'code' => 'IRR102', 'name' => 'Second Subject', 'course_id' => $course->id,
            'year_level' => 1, 'semester' => 2, 'is_active' => true,
        ]);
        $student->subjects()->attach($firstSubject->id, [
            'academic_year_id' => $year->id, 'semester_id' => $first->id,
        ]);

        $this->actingAs($admin)->put(route('admin.settings.update'), ['semester' => 2])
            ->assertSessionHasNoErrors();
        $this->put(route('admin.students.update', $student), [
            'name' => $studentUser->name,
            'email' => $studentUser->email,
            'student_number' => $student->student_number,
            'student_type' => 'irregular',
            'address' => $student->address,
            'subject_ids' => [$secondSubject->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('student_subject', [
            'student_id' => $student->id, 'subject_id' => $firstSubject->id,
            'academic_year_id' => $year->id, 'semester_id' => $first->id,
        ]);
        $this->assertDatabaseHas('student_subject', [
            'student_id' => $student->id, 'subject_id' => $secondSubject->id,
            'academic_year_id' => $year->id, 'semester_id' => $second->id,
        ]);
    }
}
