<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdditionalDemoUsersSeeder extends Seeder
{
    private const PASSWORD = 'Password123!';

    public function run(): void
    {
        DB::transaction(function (): void {
            $course = DB::table('courses')->where('code', 'BSIT')->first();
            $section = DB::table('sections')
                ->where('course_id', $course?->id)
                ->where('year_level', 1)
                ->where('name', 'A')
                ->first();
            $academicYear = DB::table('academic_years')->where('is_current', true)->first();
            $semester = DB::table('semesters')->where('name', 'Second Semester')->first();
            $reason = DB::table('reason_categories')->where('name', 'Illness or Medical Condition')->first();
            $subjects = DB::table('subjects')
                ->where('course_id', $course?->id)
                ->where('year_level', 1)
                ->where('semester', 2)
                ->whereIn('code', ['CC103', 'CC104'])
                ->get()
                ->keyBy('code');

            if (! $course || ! $section || ! $academicYear || ! $semester || ! $reason || $subjects->count() !== 2) {
                throw new \RuntimeException('The BSIT academic reference data required by this seeder is incomplete.');
            }

            // Keep demo accounts easy to identify in screenshots and local testing.
            $studentDefinitions = [
                ['name' => 'student1', 'email' => 'student@gmail.com', 'number' => '26-10001', 'address' => 'Guimba, Nueva Ecija'],
                ['name' => 'student2', 'email' => 'student2@gmail.com', 'number' => '26-10002', 'address' => 'Cuyapo, Nueva Ecija'],
                ['name' => 'student3', 'email' => 'student3@gmail.com', 'number' => '26-10003', 'address' => 'Talavera, Nueva Ecija'],
                ['name' => 'student4', 'email' => 'student4@gmail.com', 'number' => '26-10004', 'address' => 'Gapan, Nueva Ecija'],
                ['name' => 'student5', 'email' => 'student5@gmail.com', 'number' => '26-10005', 'address' => 'Cabanatuan, Nueva Ecija'],
            ];

            $studentUsers = [];
            $studentIds = [];
            foreach ($studentDefinitions as $studentDefinition) {
                $studentUser = $this->user($studentDefinition['name'], $studentDefinition['email'], 'student');
                $studentUsers[] = $studentUser;
                $studentIds[] = $this->student(
                    $studentUser->id,
                    $studentDefinition['number'],
                    $studentDefinition['address'],
                    $course->id,
                    $section->id
                );
            }

            $facultyOneUser = $this->user('faculty 1', 'faculty1@gmail.com', 'faculty');
            $facultyTwoUser = $this->user('faculty 2', 'faculty2@gmail.com', 'faculty');

            $facultyOneId = $this->faculty($facultyOneUser->id, 'FAC-2026-101', 'faculty 1');
            $facultyTwoId = $this->faculty($facultyTwoUser->id, 'FAC-2026-102', 'faculty 2');

            foreach ($studentIds as $studentId) {
                foreach ($subjects as $subject) {
                    DB::table('student_subject')->updateOrInsert(
                        [
                            'student_id' => $studentId,
                            'subject_id' => $subject->id,
                            'academic_year_id' => $academicYear->id,
                            'semester_id' => $semester->id,
                        ],
                        ['created_at' => now(), 'updated_at' => now()]
                    );
                }
            }

            $this->assignment($facultyOneId, $course->id, $subjects['CC103']->id, $section->id);
            $this->assignment($facultyTwoId, $course->id, $subjects['CC104']->id, $section->id);

            $reference = 'b872c3f4-7a6b-4f72-9a1e-202611250001';
            $submittedAt = '2026-11-25 08:15:00';
            $reviewedAt = '2026-11-25 09:00:00';
            $approvedAt = '2026-11-25 09:10:00';
            $acknowledgedAt = '2026-11-25 10:00:00';
            $completedAt = '2026-11-25 10:05:00';

            DB::table('excuse_requests')->updateOrInsert(
                ['reference_number' => $reference],
                [
                    'student_id' => $studentIds[0],
                    'subject_id' => $subjects['CC103']->id,
                    'facilitator_id' => $facultyOneId,
                    'academic_year_id' => $academicYear->id,
                    'semester_id' => $semester->id,
                    'absence_date' => '2026-11-24',
                    'attendance_type' => 'absent',
                    'start_time' => null,
                    'end_time' => null,
                    'reason_category_id' => $reason->id,
                    'explanation' => 'The student was absent due to a fever and was advised to rest at home.',
                    'guardian_name' => 'Elena Mendoza',
                    'guardian_contact' => '09171234567',
                    'status' => 'completed',
                    'official_remarks' => 'Supporting details verified. Excuse request approved and completed.',
                    'slip_remark' => 'EXCUSED',
                    'slip_issuer_name' => 'System Administrator',
                    'submitted_at' => $submittedAt,
                    'reviewed_at' => $reviewedAt,
                    'approved_at' => $approvedAt,
                    'rejected_at' => null,
                    'acknowledged_at' => $acknowledgedAt,
                    'completed_at' => $completedAt,
                    'reviewed_by' => DB::table('users')->where('role', 'admin')->value('id'),
                    'reported_year_level' => 1,
                    'reported_section_id' => $section->id,
                    'reported_section_name' => $section->name,
                    'reported_course_code' => $course->code,
                    'created_at' => $submittedAt,
                    'updated_at' => $completedAt,
                ]
            );

            $requestId = DB::table('excuse_requests')->where('reference_number', $reference)->value('id');

            DB::table('excuse_request_subject')->updateOrInsert(
                ['excuse_request_id' => $requestId, 'subject_id' => $subjects['CC103']->id],
                ['facilitator_id' => $facultyOneId, 'created_at' => $submittedAt, 'updated_at' => $completedAt]
            );

            DB::table('instructor_acknowledgments')->updateOrInsert(
                ['excuse_request_id' => $requestId],
                [
                    'faculty_id' => $facultyOneId,
                    'remarks' => 'Confirmed. The student may complete the missed classroom activity.',
                    'admitted' => true,
                    'allow_missed_activities' => true,
                    'created_at' => $acknowledgedAt,
                    'updated_at' => $acknowledgedAt,
                ]
            );

            $history = [
                [null, 'draft', $studentUsers[0]->id, 'Request created for 1 subject(s)', $submittedAt],
                ['draft', 'submitted', $studentUsers[0]->id, null, $submittedAt],
                ['submitted', 'under_review', DB::table('users')->where('role', 'admin')->value('id'), null, $reviewedAt],
                ['under_review', 'approved', DB::table('users')->where('role', 'admin')->value('id'), 'Request verified and approved.', $approvedAt],
                ['approved', 'acknowledged', $facultyOneUser->id, 'Confirmed by the assigned faculty member.', $acknowledgedAt],
                ['acknowledged', 'completed', $facultyOneUser->id, 'Acknowledgment completed.', $completedAt],
            ];

            foreach ($history as [$previous, $new, $actor, $remarks, $at]) {
                DB::table('request_status_histories')->updateOrInsert(
                    ['excuse_request_id' => $requestId, 'new_status' => $new],
                    [
                        'previous_status' => $previous,
                        'action_by' => $actor,
                        'remarks' => $remarks,
                        'created_at' => $at,
                        'updated_at' => $at,
                    ]
                );
            }
        });
    }

    private function user(string $name, string $email, string $role): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $name,
            'password' => self::PASSWORD,
            'role' => $role,
            'roles' => null,
            'is_active' => true,
            'email_verified_at' => now(),
            'registration_verified_at' => $role === 'student' ? now() : null,
            'registration_declined_at' => null,
            'registration_decline_reason' => null,
        ])->save();

        return $user;
    }

    private function student(int $userId, string $number, string $address, int $courseId, int $sectionId): int
    {
        DB::table('students')->updateOrInsert(
            ['student_number' => $number],
            [
                'user_id' => $userId,
                'student_type' => 'regular',
                'address' => $address,
                'assessment_form_status' => 'approved',
                'assessment_form_approved_at' => now(),
                'course_id' => $courseId,
                'section_id' => $sectionId,
                'year_level' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return DB::table('students')->where('student_number', $number)->value('id');
    }

    private function faculty(int $userId, string $number, string $name): int
    {
        DB::table('faculty')->updateOrInsert(
            ['employee_number' => $number],
            [
                'user_id' => $userId,
                'name' => $name,
                'designation' => 'Course Facilitator',
                'archived_at' => null,
                'archive_metadata' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return DB::table('faculty')->where('employee_number', $number)->value('id');
    }

    private function assignment(int $facultyId, int $courseId, int $subjectId, int $sectionId): void
    {
        DB::table('instructor_assignments')->updateOrInsert(
            [
                'faculty_id' => $facultyId,
                'course_id' => $courseId,
                'subject_id' => $subjectId,
                'year_level' => 1,
                'section_id' => $sectionId,
            ],
            ['is_active' => true, 'retired_at' => null, 'created_at' => now(), 'updated_at' => now()]
        );
    }
}
