<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdministratorAccountCreated;
use App\Models\User;
use App\Models\Faculty;
use App\Services\AccountArchiveService;
use App\Services\InvalidateUserSessions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserAccountController extends Controller
{
    public function index(Request $request)
    {
        $accounts = User::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where(fn ($user) => $user
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->when($request->filled('role'), fn ($query) => $query->where(fn ($roles) => $roles
                ->whereJsonContains('roles', $request->role)
                ->orWhere(fn ($legacy) => $legacy->whereNull('roles')->where('role', $request->role))))
            ->when($request->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByRaw("case when role = 'admin' then 0 else 1 end")
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.accounts.index', [
            'accounts' => $accounts,
            'roles' => collect(['admin', 'program_head', 'faculty', 'adviser', 'student']),
        ]);
    }

    public function edit(User $account)
    {
        return view('admin.accounts.edit', [
            'account' => $account,
            'unlinkedFaculty' => Faculty::whereNull('user_id')->whereNull('archived_at')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.accounts.create');
    }

    public function store(Request $request)
    {
        if (! $request->has('roles') && $request->filled('role')) {
            $request->merge(['roles' => [$request->input('role')]]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'distinct', Rule::in(['admin', 'program_head', 'faculty', 'adviser'])],
            'adviser_year_level' => [Rule::requiredIf(fn () => in_array('adviser', $request->input('roles', []), true)), 'nullable', 'integer', 'between:1,5'],
        ]);
        $roles = array_values($data['roles']);
        $data['role'] = $roles[0];
        $data['roles'] = $roles;
        $data['adviser_year_level'] = in_array('adviser', $roles, true) ? (int) $data['adviser_year_level'] : null;

        $password = Str::random(64);

        DB::transaction(function () use ($data, $password) {
            $administrator = (new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $password,
            ]))->forceFill([
                'role' => $data['role'],
                'roles' => $data['roles'],
                'adviser_year_level' => $data['adviser_year_level'],
                'is_active' => true,
            ]);
            $administrator->save();

            if ($administrator->hasRole('faculty')) {
                Faculty::create(['user_id' => $administrator->id, 'name' => $administrator->name, 'designation' => 'Course Facilitator']);
            }

            $token = Password::broker()->createToken($administrator);
            Mail::to($administrator->email)->send(new AdministratorAccountCreated(
                $administrator,
                route('password.reset', ['token' => $token, 'email' => $administrator->email]),
            ));
        });

        return redirect()->route('admin.accounts.index')->with('success', 'Account created and password setup link emailed.');
    }

    public function update(Request $request, User $account, InvalidateUserSessions $invalidateSessions)
    {
        if (! $request->has('roles') && $request->filled('role')) {
            $request->merge(['roles' => [$request->input('role')]]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'distinct', Rule::in(['admin', 'program_head', 'faculty', 'adviser', 'student'])],
            'adviser_year_level' => [Rule::requiredIf(fn () => in_array('adviser', $request->input('roles', []), true)), 'nullable', 'integer', 'between:1,5'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'faculty_id' => ['nullable', Rule::exists('faculty', 'id')->whereNull('user_id')->whereNull('archived_at')],
        ]);

        $roles = array_values($data['roles']);
        $isStudentAccount = $account->hasRole('student') || $account->student()->exists();
        if ($isStudentAccount && ($roles !== ['student'])) {
            return back()->withErrors(['roles' => 'A student account must remain a student account.'])->withInput();
        }
        if (! $isStudentAccount && in_array('student', $roles, true)) {
            return back()->withErrors(['roles' => 'A staff account cannot be changed to a student account.'])->withInput();
        }
        if ($data['email'] !== $account->email) {
            return back()->withErrors(['email' => 'An account email address cannot be changed.'])->withInput();
        }
        $data['role'] = $roles[0];
        $data['roles'] = $roles;
        $data['adviser_year_level'] = in_array('adviser', $roles, true) ? (int) $data['adviser_year_level'] : null;

        if ($account->is($request->user()) && (! array_intersect($roles, ['admin', 'program_head']) || ! (bool) $data['is_active'])) {
            return back()->withErrors(['is_active' => 'You cannot remove your own administrative access or disable your current account.'])->withInput();
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        DB::transaction(function () use ($account, $data, $roles, $request, $invalidateSessions) {
            $account->fill([
                'name' => $data['name'],
            ]);
            if (isset($data['password'])) {
                $account->password = $data['password'];
                $account->remember_token = Str::random(60);
            }
            $account->forceFill([
                'role' => $data['role'],
                'roles' => $data['roles'],
                'adviser_year_level' => $data['adviser_year_level'],
                'is_active' => (bool) $data['is_active'],
            ])->save();
            if (isset($data['password'])) {
                $invalidateSessions($account, $account->is($request->user()) ? $request->session()->getId() : null);
            }
            if (in_array('faculty', $roles, true)) {
                $faculty = $account->faculty;
                if (! $faculty && filled($data['faculty_id'] ?? null)) {
                    $faculty = Faculty::whereNull('user_id')->lockForUpdate()->findOrFail($data['faculty_id']);
                }
                $faculty ??= new Faculty;
                $faculty->fill(['name' => $account->name, 'designation' => $faculty->designation ?: 'Course Facilitator']);
                $faculty->user()->associate($account);
                $faculty->save();
            } elseif ($account->faculty) {
                $account->faculty->update(['name' => $account->name]);
            }
        });

        return redirect()->route('admin.accounts.index')->with('success', 'User account updated.');
    }

    public function destroy(Request $request, User $account, AccountArchiveService $archives)
    {
        if ($account->is($request->user())) {
            return back()->with('error', 'You cannot delete the account you are currently using.');
        }

        $archive = $archives->archiveAndRemove($account, $request->user());

        return redirect()->route('admin.accounts.index')->with('success', $archive->outcome === 'deleted'
            ? 'Account deleted. Its records and files are available in Account Archives.'
            : 'Account archived and disabled. Linked live records were retained.');
    }
}
