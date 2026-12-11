<?php

namespace Tests\Feature;

use App\Mail\PasswordChangeOtp;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_are_sent_to_requests_and_do_not_see_dashboard_navigation(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertRedirect(route('requests.index'));

        $this->actingAs($student)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('My Requests')
            ->assertDontSee('>Dashboard<', false);
    }

    public function test_authenticated_pages_are_not_cached_and_cannot_be_reopened_after_logout(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $protectedResponse = $this->actingAs($student)->get(route('profile'));

        $protectedResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $protectedResponse->headers->get('Cache-Control'));
        $protectedResponse->assertHeader('Pragma', 'no-cache');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get(route('requests.index'))->assertRedirect(route('login'));
    }

    public function test_user_can_update_their_profile_details(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $this->actingAs($student)
            ->put(route('profile.update'), [
                'name' => 'Updated Student',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Updated Student',
            'email' => $student->email,
            'role' => 'student',
        ]);
    }

    public function test_student_cannot_change_email_through_profile_request(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $this->actingAs($student)
            ->put(route('profile.update'), [
                'name' => 'Updated Student',
                'email' => 'new@example.com',
            ])
            ->assertSessionHasErrors('email', null, 'details');

        $this->assertSame($student->email, $student->fresh()->email);
        $this->assertSame($student->name, $student->fresh()->name);

        $this->get(route('profile'))
            ->assertOk()
            ->assertDontSee('name="email"', false);
    }

    public function test_student_can_submit_one_assessment_form_and_admin_can_approve_it(): void
    {
        Storage::fake('local');
        $course = Course::create(['code' => 'BSIT', 'name' => 'BS Information Technology']);
        $section = Section::create(['course_id' => $course->id, 'name' => 'A', 'year_level' => 1]);
        $academicYear = AcademicYear::create(['name' => '2026-2027', 'is_current' => true]);
        $firstSemester = Semester::create(['name' => 'First Semester', 'is_current' => true]);
        $user = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $student = Student::create([
            'user_id' => $user->id, 'student_number' => '2026-1001',
            'course_id' => $course->id, 'section_id' => $section->id, 'year_level' => 1,
        ]);

        $this->actingAs($user)->get(route('profile'))
            ->assertOk()
            ->assertSee('Add assessment form');

        $this->put(route('profile.assessment-form.update'), [
            'assessment_form' => UploadedFile::fake()->image('first.png', 200, 200),
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $form = $student->assessmentForms()->firstOrFail();
        $firstPath = $form->path;
        Storage::disk('local')->assertExists($firstPath);
        $this->get(route('profile.assessment-form.show'))->assertOk();

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('Pending approval')
            ->assertSee('assessment-form-preview', false)
            ->assertDontSee('Replace assessment form')
            ->assertDontSee('Replace Form');

        $this->put(route('profile.assessment-form.update'), [
            'assessment_form' => UploadedFile::fake()->image('replacement.jpg', 200, 200),
        ])->assertSessionHasErrors('assessment_form', null, 'assessment');

        $student->refresh();
        Storage::disk('local')->assertExists($firstPath);
        $this->assertDatabaseCount('student_assessment_forms', 1);
        $this->assertSame('first.png', $form->fresh()->original_name);
        $this->assertNull($form->fresh()->approved_at);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Assessment form')
            ->assertSee('Pending approval');
        $this->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSee("admin-assessment-form-preview-{$form->id}", false)
            ->assertSee('Academic year')
            ->assertSee('Semester')
            ->assertSee('File name')
            ->assertSee('first.png')
            ->assertSee('View')
            ->assertSee('Mark not approved')
            ->assertSee('Approve form')
            ->assertDontSee('cursor-zoom-in', false)
            ->assertDontSee('target="_blank"', false);
        $this->get(route('admin.students.assessment-forms.show', [$student, $form]))
            ->assertOk();
        $this->patch(route('admin.students.assessment-forms.reject', [$student, $form]))
            ->assertSessionHas('success');
        $form->refresh();
        $this->assertSame('not_approved', $form->status);
        $this->assertNull($form->approved_at);
        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Not approved');
        $this->actingAs($user)->get(route('profile'))
            ->assertOk()
            ->assertSee('Not approved')
            ->assertSee('Review failed');

        $this->actingAs($admin);
        $this
            ->patch(route('admin.students.assessment-forms.approve', [$student, $form]))
            ->assertSessionHas('success');

        $form->refresh();
        $this->assertSame('approved', $form->status);
        $this->assertNotNull($form->approved_at);
        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Approved');
        $this->actingAs($user)->get(route('profile'))
            ->assertOk()
            ->assertSee('Approved')
            ->assertSee('Verified');

        $firstSemester->update(['is_current' => false]);
        Semester::create(['name' => 'Second Semester', 'is_current' => true]);
        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('Add assessment form')
            ->assertSee('Previous submissions')
            ->assertSee($academicYear->name);
        $this->actingAs($admin)->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Not submitted');

        $this->actingAs($user)->put(route('profile.assessment-form.update'), [
            'assessment_form' => UploadedFile::fake()->image('second-semester.png', 200, 200),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('student_assessment_forms', 2);
        $this->actingAs($admin)->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSee('First Semester')
            ->assertSee('Second Semester')
            ->assertSee('first.png')
            ->assertSee('second-semester.png');
    }

    public function test_non_student_cannot_upload_or_view_a_student_assessment_form(): void
    {
        $faculty = User::factory()->create(['role' => 'faculty', 'is_active' => true]);

        $this->actingAs($faculty)->put(route('profile.assessment-form.update'), [
            'assessment_form' => UploadedFile::fake()->image('assessment.png', 200, 200),
        ])->assertForbidden();
        $this->get(route('profile.assessment-form.show'))->assertForbidden();
    }

    public function test_user_must_verify_an_emailed_otp_before_changing_password(): void
    {
        Mail::fake();
        $student = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
            'password' => 'old-password',
        ]);

        $this->actingAs($student)
            ->put(route('profile.password.update'), [
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasErrors('otp', null, 'password');

        $this->postJson(route('profile.password.otp.send'))->assertOk();
        $otp = null;
        Mail::assertSent(PasswordChangeOtp::class, function ($mail) use ($student, &$otp) {
            $otp = $mail->otp;
            return $mail->hasTo($student->email);
        });

        $this->postJson(route('profile.password.otp.verify'), ['otp' => '000000'])
            ->assertUnprocessable();
        $this->postJson(route('profile.password.otp.verify'), ['otp' => $otp])
            ->assertOk();

        $this->put(route('profile.password.update'), [
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-password', $student->fresh()->password));
    }

    public function test_faculty_user_profile_update_syncs_faculty_record_name(): void
    {
        $user = User::factory()->create(['role' => 'faculty', 'name' => 'Original Faculty', 'is_active' => true]);
        $faculty = \App\Models\Faculty::create([
            'user_id' => $user->id,
            'name' => 'Original Faculty',
            'designation' => 'Instructor',
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Renamed Faculty Prof',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame('Renamed Faculty Prof', $user->fresh()->name);
        $this->assertSame('Renamed Faculty Prof', $faculty->fresh()->name);
    }
}

