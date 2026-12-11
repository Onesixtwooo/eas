<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInstructorRequest;
use App\Mail\AdministratorAccountCreated;
use App\Services\InvalidateUserSessions;
use App\Models\Faculty;
use App\Models\InstructorAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InstructorController extends Controller
{
    public function index(Request $request)
    {
        $faculty = Faculty::query()
            ->with('user')
            ->whereNull('archived_at')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where(fn ($faculty) => $faculty
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$search}%")));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.faculty.index', compact('faculty'));
    }

    public function archived(Request $request)
    {
        $faculty = Faculty::query()
            ->with('user')
            ->whereNotNull('archived_at')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where(fn ($faculty) => $faculty
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->where('email', 'like', "%{$search}%")));
            })
            ->orderByDesc('archived_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.faculty.archived', compact('faculty'));
    }

    public function createAccount()
    {
        return view('admin.faculty.create', [
            'unlinkedFaculty' => Faculty::whereNull('user_id')->whereNull('archived_at')->orderBy('name')->get(),
        ]);
    }

    public function storeAccount(Request $request)
    {
        $data = $request->validate([
            'faculty_id' => ['nullable', Rule::exists('faculty', 'id')->whereNull('user_id')->whereNull('archived_at')],
            'name' => ['required_without:faculty_id', 'nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'employee_number' => ['nullable', 'string', 'max:255', 'unique:faculty,employee_number'],
            'designation' => ['required_without:faculty_id', 'nullable', 'string', 'max:255'],
        ]);
        $existingUser = User::where('email', $data['email'])->first();
        if ($existingUser?->hasRole('student')) {
            throw ValidationException::withMessages(['email' => 'A student account cannot also be used as a faculty account.']);
        }
        if ($existingUser?->faculty && blank($data['faculty_id'] ?? null)) {
            throw ValidationException::withMessages(['faculty_id' => 'Select the existing instructor profile that this account should use.']);
        }

        $created = DB::transaction(function () use ($data, $existingUser) {
            $faculty = filled($data['faculty_id'] ?? null)
                ? Faculty::whereNull('user_id')->lockForUpdate()->findOrFail($data['faculty_id'])
                : new Faculty([
                    'name' => trim($data['name']),
                    'employee_number' => filled($data['employee_number'] ?? null) ? trim($data['employee_number']) : null,
                    'designation' => trim($data['designation']),
                ]);

            if ($existingUser) {
                $user = User::lockForUpdate()->findOrFail($existingUser->id);
                $currentFaculty = $user->faculty()->lockForUpdate()->first();
                if ($currentFaculty && ! $currentFaculty->is($faculty)) {
                    $hasRecords = InstructorAssignment::where('faculty_id', $currentFaculty->id)->exists()
                        || DB::table('subjects')->where('facilitator_id', $currentFaculty->id)->exists()
                        || DB::table('excuse_requests')->where('facilitator_id', $currentFaculty->id)->exists()
                        || DB::table('excuse_request_subject')->where('facilitator_id', $currentFaculty->id)->exists()
                        || DB::table('instructor_acknowledgments')->where('faculty_id', $currentFaculty->id)->exists();
                    if ($hasRecords) {
                        throw ValidationException::withMessages(['faculty_id' => 'The account is already linked to another faculty profile that contains academic records. Please contact the system administrator to merge them.']);
                    }
                    $currentFaculty->delete();
                }
                $user->forceFill(['roles' => array_values(array_unique([...$user->assignedRoles(), 'faculty']))])->save();
            } else {
                $password = Str::random(64);
                $user = (new User([
                    'name' => $faculty->name,
                    'email' => $data['email'],
                    'password' => $password,
                ]))->forceFill([
                    'role' => 'faculty',
                    'roles' => ['faculty'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]);
                $user->save();
            }
            $faculty->user()->associate($user);
            $faculty->save();

            if (! $existingUser) {
                $token = Password::broker()->createToken($user);
                Mail::to($user->email)->send(new AdministratorAccountCreated(
                    $user,
                    route('password.reset', ['token' => $token, 'email' => $user->email]),
                ));
            }

            return ! $existingUser;
        });

        return redirect()->route('admin.faculty.index')->with(
            'success',
            $created
                ? 'Faculty account created and password setup link emailed.'
                : 'The existing account is now connected and has Admin/Instructor access.'
        );
    }

    public function edit(Faculty $faculty)
    {
        $faculty->load('user');

        return view('admin.faculty.edit', compact('faculty'));
    }

    public function update(Request $request, Faculty $faculty, InvalidateUserSessions $invalidateSessions)
    {
        $faculty->load('user');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'employee_number' => ['nullable', 'string', 'max:255', Rule::unique('faculty', 'employee_number')->ignore($faculty)],
            'designation' => ['required', 'string', 'max:255'],
            'email' => $faculty->user_id
                ? ['required', 'email', 'max:255']
                : ['nullable'],
            'is_active' => $faculty->user_id ? ['required', 'boolean'] : ['nullable'],
            'password' => $faculty->user_id ? ['nullable', 'string', 'min:8', 'confirmed'] : ['nullable'],
        ]);

        if ($faculty->user_id && $data['email'] !== $faculty->user->email) {
            return back()->withErrors(['email' => 'An account email address cannot be changed.'])->withInput();
        }
        if ($faculty->user?->is($request->user()) && ! (bool) $data['is_active']) {
            return back()->withErrors(['is_active' => 'You cannot disable the account you are currently logged into.'])->withInput();
        }

        DB::transaction(function () use ($faculty, $data, $request, $invalidateSessions) {
            $faculty->update([
                'name' => trim($data['name']),
                'employee_number' => filled($data['employee_number'] ?? null) ? trim($data['employee_number']) : null,
                'designation' => trim($data['designation']),
            ]);

            if ($faculty->user_id) {
                $faculty->user->fill([
                    'name' => trim($data['name']),
                ]);
                if (filled($data['password'] ?? null)) {
                    $faculty->user->password = $data['password'];
                    $faculty->user->remember_token = Str::random(60);
                }
                $faculty->user->forceFill([
                    'is_active' => (bool) $data['is_active'],
                ])->save();
                if (filled($data['password'] ?? null)) {
                    $invalidateSessions(
                        $faculty->user,
                        $faculty->user->is($request->user()) ? $request->session()->getId() : null
                    );
                }
            }
        });

        return redirect()->route('admin.faculty.index')->with('success', 'Faculty information updated.');
    }

    public function bulkArchive(Request $request, InvalidateUserSessions $invalidateSessions)
    {
        $data = $request->validate([
            'faculty_ids' => ['required', 'array', 'min:1'],
            'faculty_ids.*' => [
                'integer', 'distinct',
                Rule::exists('faculty', 'id')->whereNull('archived_at'),
            ],
        ], [
            'faculty_ids.required' => 'Select at least one faculty member to archive.',
        ]);

        $members = Faculty::with('user')->whereIn('id', $data['faculty_ids'])->get();
        if ($members->contains(fn (Faculty $member) => $member->user_id === $request->user()->id)) {
            return back()->with('error', 'You cannot archive the faculty profile connected to your current account.');
        }

        DB::transaction(function () use ($members, $invalidateSessions) {
            foreach ($members as $member) {
                $member->forceFill([
                    'archived_at' => now(),
                    'archive_metadata' => $member->user_id ? [
                        'user_role' => $member->user->getRawOriginal('role'),
                        'user_roles' => $member->user->assignedRoles(),
                        'user_was_active' => $member->user->is_active,
                    ] : null,
                ])->save();
                InstructorAssignment::where('faculty_id', $member->id)->update(['is_active' => false]);

                if ($member->user_id) {
                    $remainingRoles = array_values(array_diff($member->user->assignedRoles(), ['faculty']));
                    $primaryRole = $member->user->getRawOriginal('role');
                    $member->user->forceFill([
                        'role' => $remainingRoles
                            ? (in_array($primaryRole, $remainingRoles, true) ? $primaryRole : $remainingRoles[0])
                            : $primaryRole,
                        'roles' => $remainingRoles ?: ['faculty'],
                        'is_active' => (bool) $remainingRoles,
                        'remember_token' => Str::random(60),
                    ])->save();
                    $invalidateSessions($member->user);
                }
            }
        });

        return redirect()->route('admin.faculty.index')
            ->with('success', $members->count().' faculty member(s) archived. Historical requests and issued slips were retained.');
    }

    public function restore(Faculty $faculty)
    {
        abort_if($faculty->archived_at === null, 404);
        $faculty->load('user');

        DB::transaction(function () use ($faculty) {
            if ($faculty->user_id) {
                $metadata = $faculty->archive_metadata ?? [];
                $roles = array_values(array_unique($metadata['user_roles'] ?? [...$faculty->user->assignedRoles(), 'faculty']));
                if (! in_array('faculty', $roles, true)) {
                    $roles[] = 'faculty';
                }
                $primaryRole = $metadata['user_role'] ?? $faculty->user->getRawOriginal('role');
                $faculty->user->forceFill([
                    'role' => in_array($primaryRole, $roles, true) ? $primaryRole : $roles[0],
                    'roles' => $roles,
                    'is_active' => $metadata['user_was_active'] ?? true,
                    'remember_token' => Str::random(60),
                ])->save();
            }

            $faculty->forceFill(['archived_at' => null, 'archive_metadata' => null])->save();
        });

        return redirect()->route('admin.faculty.archived')
            ->with('success', 'Faculty member restored. Teaching assignments remain disabled until an administrator enables them.');
    }

    public function reassignAccount(Request $request, Faculty $faculty, InvalidateUserSessions $invalidateSessions)
    {
        $data = $request->validate([
            'admin_email' => ['required', 'email', 'max:255', 'exists:users,email'],
            'confirm_reassignment' => ['accepted'],
        ]);

        DB::transaction(function () use ($request, $faculty, $data, $invalidateSessions) {
            $faculty = Faculty::lockForUpdate()->findOrFail($faculty->id);
            $admin = User::where('email', $data['admin_email'])->lockForUpdate()->firstOrFail();
            if (! $admin->is_active || ! $admin->hasRole('admin', 'program_head') || $admin->student()->exists()) {
                throw ValidationException::withMessages(['admin_email' => 'Choose an active administrator account.']);
            }

            if ($faculty->user_id === $admin->id) {
                return;
            }

            $previousAccount = $faculty->user_id ? User::lockForUpdate()->findOrFail($faculty->user_id) : null;
            if ($previousAccount?->is($request->user())) {
                throw ValidationException::withMessages(['admin_email' => 'Ask another administrator to reassign the account you are currently using.']);
            }

            $adminFaculty = Faculty::where('user_id', $admin->id)->lockForUpdate()->first();
            if ($adminFaculty) {
                if ($this->facultyHasAcademicRecords($adminFaculty)) {
                    throw ValidationException::withMessages(['admin_email' => 'This administrator already has a faculty profile with academic records. Those profiles need a manual review before they can be combined.']);
                }
                $adminFaculty->delete();
            }

            if ($previousAccount) {
                $remainingRoles = array_values(array_diff($previousAccount->assignedRoles(), ['faculty']));
                if ($remainingRoles) {
                    $primaryRole = $previousAccount->getRawOriginal('role');
                    $previousAccount->forceFill([
                        'role' => in_array($primaryRole, $remainingRoles, true) ? $primaryRole : $remainingRoles[0],
                        'roles' => $remainingRoles,
                    ]);
                } else {
                    $previousAccount->forceFill(['is_active' => false]);
                }
                $previousAccount->remember_token = Str::random(60);
                $previousAccount->save();
                $invalidateSessions($previousAccount);
            }

            $admin->forceFill(['roles' => array_values(array_unique([...$admin->assignedRoles(), 'faculty']))])->save();
            $faculty->user()->associate($admin);
            $faculty->save();
        });

        return redirect()->route('admin.faculty.edit', $faculty)
            ->with('success', 'This instructor profile is now connected to the administrator account. Assignments and request history were retained.');
    }

    public function transferRecords(Request $request, Faculty $faculty, InvalidateUserSessions $invalidateSessions)
    {
        $data = $request->validate([
            'target_email' => ['required', 'email', 'max:255', 'exists:users,email'],
            'confirm_transfer' => ['accepted'],
        ]);

        $targetId = DB::transaction(function () use ($request, $faculty, $data, $invalidateSessions) {
            $source = Faculty::lockForUpdate()->findOrFail($faculty->id);
            $targetUser = User::where('email', $data['target_email'])->lockForUpdate()->firstOrFail();
            $target = Faculty::where('user_id', $targetUser->id)->lockForUpdate()->first();
            if (! $target || ! $targetUser->is_active || ! $targetUser->hasRole('faculty') || $targetUser->student()->exists() || $source->is($target)) {
                throw ValidationException::withMessages(['target_email' => 'Choose a different active faculty account with its own instructor profile.']);
            }

            $sourceAssignments = InstructorAssignment::where('faculty_id', $source->id)->lockForUpdate()->get();
            $targetAssignments = InstructorAssignment::where('faculty_id', $target->id)->lockForUpdate()->get();
            $key = fn ($assignment) => implode(':', [
                $assignment->course_id, $assignment->subject_id, $assignment->year_level,
                $assignment->section_id ?? 'all',
            ]);
            $occupied = $targetAssignments->map($key)->all();
            if ($sourceAssignments->contains(fn ($assignment) => in_array($key($assignment), $occupied, true))) {
                throw ValidationException::withMessages(['target_email' => 'These profiles have overlapping course, subject, year, and section assignments. Resolve the duplicate assignments before transferring records.']);
            }

            $sourceAccount = $source->user_id ? User::lockForUpdate()->findOrFail($source->user_id) : null;
            DB::table('instructor_assignments')->where('faculty_id', $source->id)->update(['faculty_id' => $target->id]);
            DB::table('subjects')->where('facilitator_id', $source->id)->update(['facilitator_id' => $target->id]);
            DB::table('excuse_requests')->where('facilitator_id', $source->id)->update(['facilitator_id' => $target->id]);
            DB::table('excuse_request_subject')->where('facilitator_id', $source->id)->update(['facilitator_id' => $target->id]);
            DB::table('instructor_acknowledgments')->where('faculty_id', $source->id)->update(['faculty_id' => $target->id]);

            // The faculty row is removed only after every live faculty reference has moved.
            if ($this->facultyHasAcademicRecords($source)) {
                throw ValidationException::withMessages(['target_email' => 'Some faculty records could not be transferred. No changes were saved.']);
            }
            $source->delete();

            if ($sourceAccount) {
                $remainingRoles = array_values(array_diff($sourceAccount->assignedRoles(), ['faculty']));
                if ($remainingRoles) {
                    $primaryRole = $sourceAccount->getRawOriginal('role');
                    $sourceAccount->forceFill([
                        'role' => in_array($primaryRole, $remainingRoles, true) ? $primaryRole : $remainingRoles[0],
                        'roles' => $remainingRoles,
                    ]);
                } else {
                    $sourceAccount->forceFill(['is_active' => false]);
                }
                $sourceAccount->remember_token = Str::random(60);
                $sourceAccount->save();
                $invalidateSessions($sourceAccount, $sourceAccount->is($request->user()) ? $request->session()->getId() : null);
                if ($sourceAccount->is($request->user())) {
                    $request->session()->forget('active_role');
                }
            }

            return $target->id;
        });

        return redirect()->route('admin.faculty.edit', $targetId)
            ->with('success', 'Faculty assignments, requests, and acknowledgments were transferred to this account. Issued slip snapshots and account messages remain as recorded.');
    }

    private function facultyHasAcademicRecords(Faculty $faculty): bool
    {
        return InstructorAssignment::where('faculty_id', $faculty->id)->exists()
            || DB::table('subjects')->where('facilitator_id', $faculty->id)->exists()
            || DB::table('excuse_requests')->where('facilitator_id', $faculty->id)->exists()
            || DB::table('excuse_request_subject')->where('facilitator_id', $faculty->id)->exists()
            || DB::table('instructor_acknowledgments')->where('faculty_id', $faculty->id)->exists();
    }

    public function create()
    {
        return view('admin.instructors.create');
    }

    public function store(StoreInstructorRequest $request)
    {
        $data = $request->validated();

        Faculty::create([
            'name' => trim($data['name']),
            'designation' => trim($data['designation']),
        ]);

        return redirect()->route('admin.instructor-assignments.index')
            ->with('success', 'Instructor added to the assignment list.');
    }
}
