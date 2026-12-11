<?php

namespace App\Http\Controllers;

use App\Mail\PasswordChangeOtp;
use App\Models\StudentAssessmentForm;
use App\Services\CurrentAcademicPeriod;
use App\Services\InvalidateUserSessions;
use App\Services\SanitizedImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Throwable;

class ProfileController extends Controller
{
    public function show(Request $request, CurrentAcademicPeriod $period)
    {
        $user = $request->user()->load(['student.course', 'student.section', 'faculty']);
        [$currentAcademicYear, $currentSemester] = $period->get();
        $currentAssessmentForm = null;
        $assessmentHistory = collect();
        if ($user->student) {
            $assessmentHistory = $user->student->assessmentForms()
                ->with(['academicYear', 'semester'])->latest('id')->get();
            if ($currentAcademicYear && $currentSemester) {
                $currentAssessmentForm = $assessmentHistory->first(fn ($form) =>
                    $form->academic_year_id === $currentAcademicYear->id
                    && $form->semester_id === $currentSemester->id);
            }
        }

        return view('profile', compact('user', 'currentAcademicYear', 'currentSemester', 'currentAssessmentForm', 'assessmentHistory'));
    }

    public function updateDetails(Request $request)
    {
        $user = $request->user();
        $data = $request->validateWithBag('details', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['prohibited'],
        ]);

        $user->update(['name' => $data['name']]);

        if ($user->faculty) {
            $user->faculty->update(['name' => $data['name']]);
        }

        return back()->with('success', 'Your profile details have been updated.');
    }

    public function updatePassword(Request $request, InvalidateUserSessions $invalidateSessions)
    {
        $verifiedAt = (int) $request->session()->get('profile_password_otp_verified_at', 0);
        $verifiedUserId = (int) $request->session()->get('profile_password_otp_user_id', 0);
        if ($verifiedUserId !== (int) $request->user()->id || $verifiedAt < now()->subMinutes(10)->timestamp) {
            return back()->withErrors([
                'otp' => 'Verify a new one-time code before changing your password.',
            ], 'password');
        }

        $data = $request->validateWithBag('password', [
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        DB::transaction(function () use ($request, $data, $invalidateSessions) {
            $user = $request->user();
            $user->forceFill([
                'password' => $data['password'],
                'remember_token' => Str::random(60),
            ])->save();
            $invalidateSessions($user, $request->session()->getId());
        });

        $request->session()->forget([
            'profile_password_otp_hash',
            'profile_password_otp_expires_at',
            'profile_password_otp_verified_at',
            'profile_password_otp_user_id',
        ]);

        return back()->with('success', 'Your password has been changed.');
    }

    public function sendPasswordOtp(Request $request)
    {
        $otp = (string) random_int(100000, 999999);
        $user = $request->user();

        Mail::to($user->email)->send(new PasswordChangeOtp($user, $otp));

        $request->session()->put([
            'profile_password_otp_hash' => hash('sha256', $otp),
            'profile_password_otp_expires_at' => now()->addMinutes(10)->timestamp,
            'profile_password_otp_user_id' => $user->id,
        ]);
        $request->session()->forget('profile_password_otp_verified_at');

        return response()->json([
            'message' => 'A six-digit verification code was sent to your email.',
            'masked_email' => $this->maskedEmail($user->email),
        ]);
    }

    public function verifyPasswordOtp(Request $request)
    {
        $data = $request->validate(['otp' => ['required', 'digits:6']]);
        $session = $request->session();

        if ((int) $session->get('profile_password_otp_user_id') !== (int) $request->user()->id) {
            return response()->json(['message' => 'Request a new verification code.'], 422);
        }
        if ((int) $session->get('profile_password_otp_expires_at', 0) < now()->timestamp) {
            return response()->json(['message' => 'The verification code has expired. Request a new code.'], 422);
        }
        if (! hash_equals((string) $session->get('profile_password_otp_hash'), hash('sha256', $data['otp']))) {
            return response()->json(['message' => 'The verification code is incorrect.'], 422);
        }

        $session->put('profile_password_otp_verified_at', now()->timestamp);
        $session->forget(['profile_password_otp_hash', 'profile_password_otp_expires_at']);

        return response()->json(['message' => 'Code verified. You can now create a new password.']);
    }

    private function maskedEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = mb_substr($name, 0, min(2, mb_strlen($name)));

        return $visible.str_repeat('*', max(3, mb_strlen($name) - mb_strlen($visible))).'@'.$domain;
    }

    public function updateAssessmentForm(Request $request, SanitizedImageStorage $images, CurrentAcademicPeriod $period)
    {
        $student = $request->user()->student;
        abort_unless($student, 403);
        [$academicYear, $semester] = $period->requireConfigured();

        if ($student->assessmentForms()->where('academic_year_id', $academicYear->id)->where('semester_id', $semester->id)->exists()) {
            return back()->withErrors([
                'assessment_form' => 'An assessment form has already been submitted for the current academic period.',
            ], 'assessment');
        }

        $data = $request->validateWithBag('assessment', [
            'assessment_form' => ['required', ...SanitizedImageStorage::validationRules()],
        ]);

        $file = $data['assessment_form'];
        $newPath = $images->store($file, 'student-assessment-forms', 'assessment_form');

        try {
            StudentAssessmentForm::create([
                'student_id' => $student->id,
                'academic_year_id' => $academicYear->id,
                'semester_id' => $semester->id,
                'path' => $newPath,
                'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                'status' => 'pending',
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($newPath);
            throw $exception;
        }

        return back()->with('success', 'Your assessment form has been submitted for approval.');
    }

    public function assessmentForm(Request $request, CurrentAcademicPeriod $period)
    {
        $student = $request->user()->student()->first();
        [$academicYear, $semester] = $period->get();
        $form = $student && $academicYear && $semester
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
}
