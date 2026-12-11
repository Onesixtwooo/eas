<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterStudentRequest;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAssessmentForm;
use App\Models\User;
use App\Models\Course;
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\Subject;
use App\Mail\StudentRegistrationDeclined;
use App\Mail\StudentEmailVerificationCode;
use App\Services\AccountArchiveService;
use App\Services\CurrentAcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Throwable;

class StudentController extends Controller
{
    public function create()
    {
        $sections = Section::with('course')->where('is_active', true)
            ->orderBy('year_level')->orderBy('name')->get();

        return view('admin.students.create', compact('sections'));
    }

    public function store(RegisterStudentRequest $request)
    {
        DB::transaction(function () use ($request) {
            $otp = (string) random_int(100000, 999999);
            $course = Course::where('code', 'BSIT')->firstOrFail();
            $section = Section::firstOrCreate([
                'course_id' => $course->id,
                'year_level' => $request->integer('year_level'),
                'name' => $request->input('block'),
            ], ['is_active' => true]);
            if (! $section->is_active) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'block' => 'This section is no longer available. Choose an active section.',
                ]);
            }
            $name = collect([$request->first_name, $request->middle_name, $request->last_name])
                ->filter()->map(fn ($part) => trim($part))->implode(' ');
            $user = (new User([
                'name' => $name,
                'email' => strtolower(trim($request->email)),
                'password' => $request->password,
            ]))->forceFill([
                'role' => 'student',
                'is_active' => true,
                'registration_verified_at' => now(),
                'email_verification_otp' => Hash::make($otp),
                'email_verification_otp_expires_at' => now()->addMinutes(10),
            ]);
            $user->save();
            Student::create([
                'user_id' => $user->id,
                'student_number' => trim($request->student_number),
                'address' => trim($request->address),
                'course_id' => $section->course_id,
                'section_id' => $section->id,
                'year_level' => $section->year_level,
            ]);
            Mail::to($user->email)->send(new StudentEmailVerificationCode($user, $otp));
        });

        return redirect()->route('admin.students.index')->with('success', 'Student account created. An email verification code was sent to the student.');
    }

    public function index(Request $request, CurrentAcademicPeriod $period)
    {
        [$currentAcademicYear, $currentSemester] = $period->get();
        $students = Student::query()
            ->with(['user', 'course', 'section', 'assessmentForms' => function ($query) use ($currentAcademicYear, $currentSemester) {
                $query->when($currentAcademicYear, fn ($q) => $q->where('academic_year_id', $currentAcademicYear->id))
                    ->when($currentSemester, fn ($q) => $q->where('semester_id', $currentSemester->id));
            }])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->input('search'));
                $query->where(function ($query) use ($search) {
                    $query->where('student_number', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('year_level'), fn ($query) => $query->where('year_level', $request->integer('year_level')))
            ->when($request->filled('section_id'), fn ($query) => $query->where('section_id', $request->integer('section_id')))
            ->when($request->status === 'active', fn ($query) => $query->whereHas('user', fn ($user) => $user->where('is_active', true)->whereNotNull('registration_verified_at')->whereNull('registration_declined_at')))
            ->when($request->status === 'inactive', fn ($query) => $query->whereHas('user', fn ($user) => $user->where('is_active', false)->whereNotNull('registration_verified_at')->whereNull('registration_declined_at')))
            ->when($request->status === 'pending', fn ($query) => $query->whereHas('user', fn ($user) => $user->whereNull('registration_verified_at')->whereNull('registration_declined_at')))
            ->when($request->status === 'declined', fn ($query) => $query->whereHas('user', fn ($user) => $user->whereNotNull('registration_declined_at')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $sections = Section::with('course')
            ->whereIn('id', Student::query()->select('section_id'))
            ->orderBy('year_level')
            ->orderBy('name')
            ->get();
        $yearLevels = Student::query()->distinct()->orderBy('year_level')->pluck('year_level');

        $summary = [
            'total' => Student::count(),
            'active' => Student::whereHas('user', fn ($query) => $query->where('is_active', true))->count(),
            'inactive' => Student::whereHas('user', fn ($query) => $query->where('is_active', false))->count(),
            'pending' => Student::whereHas('user', fn ($query) => $query->whereNull('registration_verified_at')->whereNull('registration_declined_at'))->count(),
        ];

        return view('admin.students.index', compact('students', 'sections', 'yearLevels', 'summary', 'currentAcademicYear', 'currentSemester'));
    }

    public function show(Student $student, CurrentAcademicPeriod $period)
    {
        [$currentAcademicYear, $currentSemester] = $period->get();
        $student->load(['user', 'course', 'section', 'subjects', 'assessmentForms.academicYear', 'assessmentForms.semester']);
        $currentAssessmentForm = $currentAcademicYear && $currentSemester
            ? $student->assessmentForms->first(fn ($form) => $form->academic_year_id === $currentAcademicYear->id && $form->semester_id === $currentSemester->id)
            : null;
        $assessmentHistory = $student->assessmentForms->sortByDesc('id')->values();
        $currentEnrolledSubjects = $currentAcademicYear && $currentSemester
            ? $student->subjectsForPeriod($currentAcademicYear->id, $currentSemester->id)->get()
            : collect();
        $availableSubjects = Subject::query()
            ->where('course_id', $student->course_id)
            ->where('is_active', true)
            ->where('semester', Semester::currentNumber())
            ->orderBy('year_level')->orderBy('code')->get()
            ->groupBy(fn ($subject) => $subject->year_level ?: 0);
        $student->loadCount('requests');
        $requests = $student->requests()->with(['subject', 'subjects', 'academicYear', 'semester'])
            ->orderByDesc(AcademicYear::select('name')->whereColumn('academic_years.id', 'excuse_requests.academic_year_id'))
            ->orderByDesc(Semester::select('name')->whereColumn('semesters.id', 'excuse_requests.semester_id'))
            ->latest()->orderByDesc('id')->paginate(15, ['*'], 'request_page')
            ->fragment('request-history');
        $requestGroups = $requests->getCollection()->groupBy(fn ($item) => $item->academic_year_id.':'.$item->semester_id);
        $sections = Section::where('course_id', $student->course_id)
            ->where('is_active', true)
            ->orderBy('year_level')
            ->orderBy('name')
            ->get();

        return view('admin.students.show', compact('student', 'sections', 'requests', 'requestGroups', 'availableSubjects', 'currentAcademicYear', 'currentSemester', 'currentAssessmentForm', 'assessmentHistory', 'currentEnrolledSubjects'));
    }

    public function updateAcademicPlacement(Request $request, Student $student)
    {
        $data = $request->validate([
            'year_level' => ['required', 'integer', 'between:1,5'],
            'section_id' => ['required', 'integer', 'exists:sections,id'],
        ]);

        $section = Section::whereKey($data['section_id'])
            ->where('course_id', $student->course_id)
            ->where('year_level', $data['year_level'])
            ->where('is_active', true)
            ->first();

        if (! $section) {
            return back()->withErrors([
                'section_id' => 'Select an active section for the chosen year level and the student’s current course.',
            ])->withInput();
        }

        $student->update([
            'year_level' => $section->year_level,
            'section_id' => $section->id,
        ]);

        return back()->with('success', 'Student year level and section updated successfully.');
    }

    public function updateDetails(Request $request, Student $student, CurrentAcademicPeriod $period)
    {
        [$academicYear, $semester] = $period->requireConfigured();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->user_id)],
            'student_number' => ['required', 'string', 'max:50', Rule::unique('students', 'student_number')->ignore($student->id)],
            'student_type' => ['required', Rule::in(['regular', 'irregular'])],
            'subject_ids' => [Rule::requiredIf($request->input('student_type') === 'irregular'), 'nullable', 'array', 'min:1'],
            'subject_ids.*' => [
                'integer', 'distinct',
                Rule::exists('subjects', 'id')->where(fn ($query) => $query
                    ->where('course_id', $student->course_id)
                    ->where('semester', $semester->number())
                    ->where('is_active', true)),
            ],
            'address' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($student, $data, $academicYear, $semester): void {
            $student->update([
                'student_number' => trim($data['student_number']),
                'student_type' => $data['student_type'],
                'address' => trim($data['address']),
            ]);
            $student->user->update(['name' => trim($data['name']), 'email' => strtolower(trim($data['email']))]);

            DB::table('student_subject')
                ->where('student_id', $student->id)
                ->where('academic_year_id', $academicYear->id)
                ->where('semester_id', $semester->id)
                ->delete();
            if ($data['student_type'] === 'irregular') {
                $now = now();
                DB::table('student_subject')->insert(collect($data['subject_ids'] ?? [])->map(fn ($subjectId) => [
                    'student_id' => $student->id,
                    'subject_id' => $subjectId,
                    'academic_year_id' => $academicYear->id,
                    'semester_id' => $semester->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            }
        });

        return back()->with('success', 'Student information updated successfully.');
    }

    public function sendPasswordReset(Student $student)
    {
        $status = Password::sendResetLink(['email' => $student->user->email]);

        return back()->with(
            $status === Password::RESET_LINK_SENT ? 'success' : 'error',
            $status === Password::RESET_LINK_SENT
                ? 'A password reset link was sent to the student\'s email address.'
                : 'The password reset email could not be sent. Please try again.'
        );
    }

    public function toggleStatus(Student $student)
    {
        if ($student->user->registration_declined_at) {
            return back()->with('error', 'A declined registration cannot be activated. Archive the account.');
        }

        $student->user->forceFill(['is_active' => ! $student->user->is_active])->save();

        return back()->with(
            'success',
            $student->user->is_active ? 'Student account activated.' : 'Student account deactivated.'
        );
    }

    public function verify(Student $student, CurrentAcademicPeriod $period)
    {
        User::whereKey($student->user_id)
            ->whereNull('registration_verified_at')
            ->whereNull('registration_declined_at')
            ->update(['registration_verified_at' => now()]);
        $student->user->refresh();

        if ($student->user->registration_declined_at) {
            return back()->with('error', 'A declined registration cannot be verified. Archive the account if it still exists.');
        }

        [$academicYear, $semester] = $period->get();
        $form = $academicYear && $semester
            ? $student->assessmentForms()->where('academic_year_id', $academicYear->id)->where('semester_id', $semester->id)->first()
            : null;
        if ($form && $form->status !== 'approved') {
            $form->update(['approved_at' => now(), 'status' => 'approved']);
        }

        $message = ! $student->user->is_active
            ? 'Student registration verified. The account remains inactive until activated.'
            : ($student->user->email_verified_at
                ? 'Student registration verified. The student can now sign in.'
                : 'Student registration verified. The student can sign in after verifying their email address.');

        return back()->with('success', $message);
    }

    public function decline(Request $request, Student $student, AccountArchiveService $archives)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
            'confirm_delete' => ['required', 'accepted'],
        ]);

        $updated = User::whereKey($student->user_id)
            ->whereNull('registration_verified_at')
            ->whereNull('registration_declined_at')
            ->update([
                'registration_declined_at' => now(),
                'registration_decline_reason' => trim($data['reason']),
                'is_active' => false,
            ]);
        if (! $updated) {
            return back()->with('error', 'Only pending registrations can be declined.');
        }
        $student->user->refresh();

        $recipient = $student->user->email;
        $notice = new StudentRegistrationDeclined($student->user);
        $archive = $archives->archiveAndRemove($student->user, $request->user());

        try {
            Mail::to($recipient)->send($notice);
        } catch (Throwable $error) {
            Log::error('Declined registration notification could not be sent.', [
                'archive_id' => $archive->archive_id,
                'error' => $error->getMessage(),
            ]);

            return redirect()->route('admin.students.index')->with('error',
                'Registration declined and archived, but the notification email could not be sent.');
        }

        return redirect()->route('admin.students.index')->with('success',
            $archive->outcome === 'deleted'
                ? 'Registration declined. The account was deleted, its records archived, and the student notified.'
                : 'Registration declined. The account was disabled, its records archived, and the student notified.');
    }

    public function assessmentForm(Student $student, CurrentAcademicPeriod $period)
    {
        [$academicYear, $semester] = $period->get();
        $form = $academicYear && $semester
            ? $student->assessmentForms()->where('academic_year_id', $academicYear->id)->where('semester_id', $semester->id)->first()
            : null;
        abort_unless($form && Storage::disk('local')->exists($form->path), 404);

        return Storage::disk('local')->response(
            $form->path,
            $form->original_name,
            [
                'Content-Security-Policy' => "default-src 'none'; sandbox",
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function approveAssessmentForm(Student $student, CurrentAcademicPeriod $period)
    {
        [$academicYear, $semester] = $period->get();
        $form = $academicYear && $semester
            ? $student->assessmentForms()->where('academic_year_id', $academicYear->id)->where('semester_id', $semester->id)->first()
            : null;
        if (! $form || ! Storage::disk('local')->exists($form->path)) {
            return back()->with('error', 'This student has not submitted an assessment form.');
        }

        if ($form->status === 'approved') {
            return back()->with('success', 'The assessment form is already approved.');
        }

        $form->update(['approved_at' => now(), 'status' => 'approved']);

        return back()->with('success', 'The assessment form has been approved.');
    }

    public function rejectAssessmentForm(Student $student, CurrentAcademicPeriod $period)
    {
        [$academicYear, $semester] = $period->get();
        $form = $academicYear && $semester
            ? $student->assessmentForms()->where('academic_year_id', $academicYear->id)->where('semester_id', $semester->id)->first()
            : null;
        if (! $form || ! Storage::disk('local')->exists($form->path)) {
            return back()->with('error', 'This student has not submitted an assessment form.');
        }

        $form->update(['approved_at' => null, 'status' => 'not_approved']);

        return back()->with('success', 'The assessment form has been marked as not approved.');
    }

    public function assessmentFormRecord(Student $student, StudentAssessmentForm $assessmentForm)
    {
        abort_unless($assessmentForm->student_id === $student->id
            && Storage::disk('local')->exists($assessmentForm->path), 404);

        return Storage::disk('local')->response(
            $assessmentForm->path,
            $assessmentForm->original_name,
            [
                'Content-Security-Policy' => "default-src 'none'; sandbox",
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function approveAssessmentFormRecord(Student $student, StudentAssessmentForm $assessmentForm)
    {
        abort_unless($assessmentForm->student_id === $student->id, 404);
        $assessmentForm->update(['approved_at' => now(), 'status' => 'approved']);

        return back()->with('success', 'The assessment form has been approved.');
    }

    public function rejectAssessmentFormRecord(Student $student, StudentAssessmentForm $assessmentForm)
    {
        abort_unless($assessmentForm->student_id === $student->id, 404);
        $assessmentForm->update(['approved_at' => null, 'status' => 'not_approved']);

        return back()->with('success', 'The assessment form has been marked as not approved.');
    }

    public function destroy(Student $student, AccountArchiveService $archives)
    {
        $archive = $archives->archiveAndRemove($student->user, auth()->user());

        return redirect()->route('admin.students.index')
            ->with('success', $archive->outcome === 'deleted'
                ? 'Student account deleted and its records archived.'
                : 'Student account archived and disabled; linked records remain active.');
    }

    public function bulkDestroy(Request $request, AccountArchiveService $archives)
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'distinct', 'exists:students,id'],
        ], [
            'student_ids.required' => 'Select at least one student to delete.',
        ]);

        $students = Student::with('user')
            ->whereIn('id', $data['student_ids'])
            ->get();

        $count = $students->count();
        $outcomes = $archives->archiveManyAndRemove($students->pluck('user'), $request->user())->pluck('outcome');

        return redirect()->route('admin.students.index')
            ->with('success', "{$count} student account(s) archived: {$outcomes->filter(fn ($outcome) => $outcome === 'deleted')->count()} deleted, {$outcomes->filter(fn ($outcome) => $outcome === 'deactivated')->count()} disabled.");
    }

    public function bulkDeactivate(Request $request)
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'distinct', 'exists:students,id'],
        ], [
            'student_ids.required' => 'Select at least one student to deactivate.',
        ]);

        $userIds = Student::whereIn('id', $data['student_ids'])->select('user_id');
        $count = User::whereIn('id', $userIds)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        return redirect()->route('admin.students.index')
            ->with('success', $count === 0
                ? 'Selected student accounts are already inactive.'
                : "{$count} student account(s) deactivated.");
    }

}
