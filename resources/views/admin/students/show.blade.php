@extends('layouts.app')

@section('title', $student->user->name)

@section('content')
<a href="{{ route('admin.students.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#15803d] transition hover:gap-3">← Back to students</a>

<div class="relative mt-5 flex flex-col justify-between gap-5 overflow-visible rounded-3xl border border-emerald-100 bg-gradient-to-br from-[#14532d] via-[#166534] to-[#15803d] p-6 text-white shadow-lg shadow-emerald-900/10 sm:flex-row sm:items-center sm:p-8">
    <div class="flex items-center gap-4">
        <span class="grid size-16 place-items-center rounded-2xl border border-white/30 bg-white/15 text-2xl font-bold text-white shadow-inner">{{ strtoupper(substr($student->user->name, 0, 1)) }}</span>
        <div>
            <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-100">Student profile</p><h1 class="mt-1 text-2xl font-bold">{{ $student->user->name }}</h1>
            <p class="mt-1 text-emerald-100">{{ $student->student_number }}</p>
        </div>
    </div>
    <div class="flex flex-wrap items-center justify-end gap-2 sm:gap-3">
        @if($student->user->registration_declined_at)
            <span class="order-first w-fit shrink-0 rounded-full bg-red-100 px-4 py-2 text-sm font-bold text-red-800">Registration Declined</span>
        @elseif(! $student->user->registration_verified_at)
            <span class="order-first w-fit shrink-0 rounded-full bg-amber-100 px-4 py-2 text-sm font-bold text-amber-800">Pending Verification</span>
        @else
            <span class="order-first w-fit shrink-0 rounded-full bg-white/15 px-4 py-2 text-sm font-bold ring-1 ring-white/30">{{ $student->user->is_active ? 'Active Account' : 'Inactive Account' }}</span>
        @endif
        <form method="post" action="{{ route('messages.select', $student) }}" class="order-2">
            @csrf
            <button class="h-11 shrink-0 rounded-xl bg-white px-4 text-sm font-bold text-[#14532d] shadow-sm transition hover:bg-emerald-50">Message</button>
        </form>
        @unless($student->user->registration_declined_at)
            <details class="group relative order-3">
                <summary class="flex h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-white/40 bg-white/10 px-4 text-sm font-bold text-white transition hover:bg-white/20 [&::-webkit-details-marker]:hidden">
                    Actions <span class="text-xs transition group-open:rotate-180">⌄</span>
                </summary>
                <div class="absolute right-0 top-14 z-20 min-w-52 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 text-slate-800 shadow-xl">
                    <form method="post" action="{{ route('admin.students.status', $student) }}" onsubmit="return confirm('{{ $student->user->is_active ? 'Deactivate' : 'Activate' }} this student account?')">
                        @csrf @method('PATCH')
                        <button class="w-full rounded-lg px-3 py-2.5 text-left text-sm font-semibold hover:bg-slate-100">{{ $student->user->is_active ? 'Deactivate account' : 'Activate account' }}</button>
                    </form>
                    <form method="post" action="{{ route('admin.students.destroy', $student) }}" onsubmit="return confirm('Archive this account and its records, then remove the account?')">
                        @csrf @method('DELETE')
                        <button class="w-full rounded-lg px-3 py-2.5 text-left text-sm font-semibold text-red-700 hover:bg-red-50">Delete student</button>
                    </form>
                </div>
            </details>
        @endunless
    </div>
</div>

<div class="relative mt-6 block">
    <section class="min-w-0 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 lg:mr-[344px]" x-data="{ editOpen: @json($errors->any()), assessmentPreviewId: null }">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div><h2 class="text-lg font-bold text-[#123A63]">Student Information</h2><p class="mt-1 text-sm text-slate-500">Personal and enrollment details for this student.</p></div>
            <button type="button" @click="editOpen = true" class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-bold text-emerald-800 transition hover:border-emerald-300 hover:bg-emerald-100"><span class="text-base">✎</span> Edit information</button>
        </div>
        <dl class="mt-6 grid gap-6 sm:grid-cols-2">
            @foreach([
                ['Full name', $student->user->name],
                ['Student ID', $student->student_number],
                ['Student type', ucfirst($student->student_type ?? 'regular')],
                ['Email address', $student->user->email],
                ['Course', $student->course->name],
                ['Year level', 'Year '.$student->year_level],
                ['Section', $student->section->name],
            ] as [$label, $value])
                <div class="min-w-0 rounded-2xl bg-slate-50 p-4"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt><dd class="mt-1 break-words font-medium text-slate-800">{{ $value }}</dd></div>
            @endforeach
            <div class="sm:col-span-2 min-w-0 rounded-2xl bg-slate-50 p-4"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Home address</dt><dd class="mt-1 break-words font-medium text-slate-800">{{ $student->address ?: 'Not provided' }}</dd></div>
            @if($student->student_type === 'irregular')
                <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Currently enrolled subjects</dt><dd class="mt-2 flex flex-wrap gap-2">@forelse($currentEnrolledSubjects as $subject)<span class="rounded-full bg-blue-50 px-3 py-1 text-sm font-semibold text-blue-800">{{ $subject->code }} — {{ $subject->name }}</span>@empty<span class="text-red-600">No subjects selected</span>@endforelse</dd></div>
            @endif
        </dl>
        <div x-data="{ studentType: @js(old('student_type', $student->student_type ?? 'regular')), subjectSearch: '' }" x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="edit-student-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="editOpen = false"></div>
            <form method="post" action="{{ route('admin.students.update', $student) }}" class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl border border-slate-200 bg-white p-6 shadow-2xl sm:p-8" @keydown.escape.window="editOpen = false">
            @csrf @method('PUT')
            <div class="flex items-start justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Student profile</p><h3 id="edit-student-title" class="mt-1 text-xl font-bold text-slate-900">Edit student information</h3><p class="mt-1 text-sm text-slate-500">Update the details shown on this student’s profile.</p></div><button type="button" @click="editOpen = false" class="grid size-9 place-items-center rounded-full bg-slate-100 text-xl text-slate-500 hover:bg-slate-200" aria-label="Close">×</button></div>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div><label for="edit-name">Full name</label><input id="edit-name" name="name" value="{{ old('name', $student->user->name) }}" required>@error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="edit-email">Email address</label><input id="edit-email" type="email" name="email" value="{{ old('email', $student->user->email) }}" required>@error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="edit-student-number">Student ID</label><input id="edit-student-number" name="student_number" value="{{ old('student_number', $student->student_number) }}" required>@error('student_number')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                <div><label for="edit-student-type">Student type</label><select id="edit-student-type" name="student_type" x-model="studentType" required><option value="regular">Regular</option><option value="irregular">Irregular</option></select>@error('student_type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label for="edit-address">Home address</label><textarea id="edit-address" name="address" rows="3" required>{{ old('address', $student->address) }}</textarea>@error('address')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                <div x-show="studentType === 'irregular'" x-cloak class="sm:col-span-2 rounded-2xl border border-blue-100 bg-blue-50/60 p-4">
                    <div class="flex items-start justify-between gap-3"><div><p class="font-bold text-slate-900">Currently enrolled subjects</p><p class="mt-1 text-sm text-slate-600">Choose the subjects this irregular student is taking now.</p></div><span class="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-blue-800">{{ $availableSubjects->flatten()->count() }} available</span></div>
                    <div class="relative mt-4"><label for="subject-search" class="sr-only">Search subjects</label><input id="subject-search" type="search" x-model.debounce.150ms="subjectSearch" placeholder="Search by subject code or name..." class="w-full rounded-xl border-white bg-white pr-20 shadow-sm"><button type="button" x-show="subjectSearch" x-cloak @click="subjectSearch = ''" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-blue-700 hover:text-blue-900">Clear</button></div>
                    @forelse($availableSubjects as $year => $yearSubjects)
                        <div class="mt-4"><p class="text-xs font-bold uppercase tracking-wide text-blue-900">{{ $year ? 'Year '.$year : 'Other subjects' }}</p><div class="mt-2 grid gap-2 sm:grid-cols-2">@foreach($yearSubjects as $subject)<label x-show="!subjectSearch || @js(strtolower($subject->code.' '.$subject->name)).includes(subjectSearch.toLowerCase())" class="flex cursor-pointer items-start gap-3 rounded-xl border border-white bg-white p-3 font-normal shadow-sm transition hover:border-blue-300"><input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}" class="mt-1 size-4 w-auto" @checked(in_array($subject->id, old('subject_ids', $currentEnrolledSubjects->pluck('id')->all())))><span><strong class="text-slate-800">{{ $subject->code }}</strong><span class="mt-0.5 block text-sm text-slate-600">{{ $subject->name }}</span></span></label>@endforeach</div></div>
                    @empty
                        <p class="mt-4 rounded-xl bg-white p-3 text-sm text-red-700">No active subjects are available for this course.</p>
                    @endforelse
                    @error('subject_ids')<p class="mt-3 text-sm font-semibold text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><button type="button" @click="editOpen = false" class="rounded-xl border border-slate-200 px-5 py-3 font-semibold text-slate-600 hover:bg-slate-50">Cancel</button><button class="rounded-xl bg-emerald-600 px-5 py-3 font-semibold text-white shadow-sm hover:bg-emerald-700">Save changes</button></div>
            </form>
        </div>
        <div id="assessment-form" class="mt-8 scroll-mt-24 border-t border-slate-200 pt-6">
            <div>
                <h3 class="font-bold text-slate-900">Assessment forms</h3>
                <p class="mt-1 text-sm text-slate-500">Saved assessment forms are listed by academic year and semester.</p>
            </div>

            @if(! $currentAssessmentForm)
                <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm font-medium text-amber-800">No assessment form uploaded for the current academic period{{ $currentAcademicYear && $currentSemester ? ': '.$currentAcademicYear->name.' · '.$currentSemester->name : '.' }}</p>
            @endif

            <div class="mt-5 overflow-x-auto rounded-2xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Academic year</th>
                            <th scope="col" class="px-4 py-3">Semester</th>
                            <th scope="col" class="px-4 py-3">File name</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($assessmentHistory as $assessmentForm)
                            @php($assessmentStatus = $assessmentForm->status)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-4 font-semibold text-slate-800">
                                    {{ $assessmentForm->academicYear->name }}
                                    @if($currentAssessmentForm?->id === $assessmentForm->id)
                                        <span class="ml-1 rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-bold uppercase text-blue-700">Current</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $assessmentForm->semester->name }}</td>
                                <td class="max-w-52 truncate px-4 py-4 text-slate-600" title="{{ $assessmentForm->original_name }}">{{ $assessmentForm->original_name }}</td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $assessmentStatus === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($assessmentStatus === 'not_approved' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">{{ $assessmentStatus === 'approved' ? 'Approved' : ($assessmentStatus === 'not_approved' ? 'Not approved' : 'Pending approval') }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right">
                                    <button type="button" @click="assessmentPreviewId = {{ $assessmentForm->id }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-emerald-700 hover:bg-slate-50">View</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No assessment forms have been uploaded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @foreach($assessmentHistory as $assessmentForm)
                @php($assessmentStatus = $assessmentForm->status)
                <div id="admin-assessment-form-preview-{{ $assessmentForm->id }}" x-cloak x-show="assessmentPreviewId === {{ $assessmentForm->id }}" @keydown.escape.window="assessmentPreviewId = null" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 p-4 sm:p-8" role="dialog" aria-modal="true" aria-labelledby="admin-assessment-preview-title-{{ $assessmentForm->id }}">
                    <div @click.outside="assessmentPreviewId = null" class="mx-auto w-full max-w-4xl overflow-hidden rounded-3xl bg-white shadow-2xl">
                        <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Assessment form</p>
                                <h3 id="admin-assessment-preview-title-{{ $assessmentForm->id }}" class="mt-1 text-lg font-bold text-slate-900">{{ $student->user->name }}</h3>
                                <p class="mt-1 text-sm text-slate-500">{{ $assessmentForm->academicYear->name }} · {{ $assessmentForm->semester->name }} · {{ $assessmentForm->original_name }}</p>
                                <span class="mt-2 inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $assessmentStatus === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($assessmentStatus === 'not_approved' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">{{ $assessmentStatus === 'approved' ? 'Approved' : ($assessmentStatus === 'not_approved' ? 'Not approved' : 'Pending approval') }}</span>
                            </div>
                            <button type="button" @click="assessmentPreviewId = null" class="grid size-9 place-items-center rounded-full text-2xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Close">&times;</button>
                        </div>
                        <div class="grid min-h-72 place-items-center bg-slate-100 p-4 sm:p-6">
                            <img src="{{ route('admin.students.assessment-forms.show', [$student, $assessmentForm]) }}" alt="Assessment form uploaded by {{ $student->user->name }}" class="max-h-[70vh] max-w-full rounded-lg bg-white object-contain shadow-sm">
                        </div>
                        <div class="flex flex-col gap-3 border-t border-slate-200 bg-white px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm text-slate-500">Choose the review result for this assessment form.</p>
                            <div class="flex flex-wrap gap-2">
                                <form method="post" action="{{ route('admin.students.assessment-forms.reject', [$student, $assessmentForm]) }}" onsubmit="return confirm('Mark this assessment form as not approved?')">
                                    @csrf @method('PATCH')
                                    <button class="rounded-xl border border-red-200 px-4 py-2.5 text-sm font-bold text-red-700 hover:bg-red-50 disabled:cursor-default disabled:bg-red-50 disabled:opacity-60" @disabled($assessmentStatus === 'not_approved')>{{ $assessmentStatus === 'not_approved' ? 'Not approved' : 'Mark not approved' }}</button>
                                </form>
                                <form method="post" action="{{ route('admin.students.assessment-forms.approve', [$student, $assessmentForm]) }}" onsubmit="return confirm('Approve this assessment form?')">
                                    @csrf @method('PATCH')
                                    <button class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700 disabled:cursor-default disabled:opacity-60" @disabled($assessmentStatus === 'approved')>{{ $assessmentStatus === 'approved' ? 'Approved' : 'Approve form' }}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <aside class="flex flex-col gap-5 lg:absolute lg:right-0 lg:top-0 lg:w-80">
        @unless($student->user->registration_declined_at)
        <div class="rounded-3xl border border-blue-100 bg-blue-50 p-6 shadow-sm">
            <h2 class="font-bold text-blue-950">Reset password</h2>
            <p class="mt-2 text-sm text-blue-800">Send a one-time password reset link to {{ $student->user->email }}.</p>
            <form method="post" action="{{ route('admin.students.send-password-reset', $student) }}" class="mt-5" onsubmit="return confirm('Send a new password reset link to this student?')">
                @csrf
                <button class="w-full rounded-xl bg-[#123A63] px-4 py-3 font-semibold text-white hover:bg-[#245B8E]">Send new credentials</button>
            </form>
        </div>
        @endunless
        <form method="post" action="{{ route('admin.students.academic-placement.update', $student) }}" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm transition-shadow hover:shadow-md" x-data="{ year: '{{ old('year_level', $student->year_level) }}' }">
            @csrf @method('PATCH')
            <h2 class="font-bold text-slate-900">Academic placement</h2>
            <p class="mt-2 text-sm text-slate-500">Update only this student’s year level and section.</p>
            <div class="mt-5">
                <label for="year_level">Year level</label>
                <select id="year_level" name="year_level" x-model="year" required>
                    @foreach(range(1, 5) as $year)
                        <option value="{{ $year }}">Year {{ $year }}</option>
                    @endforeach
                </select>
                @error('year_level')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="mt-4">
                <label for="section_id">Section</label>
                <select id="section_id" name="section_id" required>
                    <option value="">Select section</option>
                    @foreach($sections as $section)
                        <option value="{{ $section->id }}" x-show="year == '{{ $section->year_level }}'" @selected(old('section_id', $student->section_id) == $section->id)>
                            Year {{ $section->year_level }} — Section {{ $section->name }}
                        </option>
                    @endforeach
                </select>
                @error('section_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <button class="mt-5 w-full rounded-xl bg-emerald-600 px-4 py-3 font-semibold text-white hover:bg-emerald-700">Save Year & Section</button>
        </form>
        @if(! $student->user->registration_verified_at && ! $student->user->registration_declined_at)
            <div class="rounded-3xl border border-amber-200 bg-amber-50 p-6 shadow-sm">
                <h2 class="font-bold text-amber-900">Verification required</h2>
                <p class="mt-2 text-sm text-amber-800">Review the student's information and assessment form before confirming the account.</p>
                <form method="post" action="{{ route('admin.students.verify', $student) }}" onsubmit="return confirm('Confirm this student registration and allow portal login?')">
                    @csrf @method('PATCH')
                    <button class="mt-5 w-full rounded-xl bg-emerald-600 px-4 py-3 font-semibold text-white hover:bg-emerald-700">Verify Student Registration</button>
                </form>
                <form method="post" action="{{ route('admin.students.decline', $student) }}" onsubmit="return confirm('Decline this registration, delete the account, and archive its records?')" class="mt-5 border-t border-amber-200 pt-5">
                    @csrf @method('PATCH')
                    <label for="decline-reason">Reason for declining</label>
                    <textarea id="decline-reason" name="reason" rows="4" maxlength="2000" required placeholder="Explain what the student needs to correct...">{{ old('reason') }}</textarea>
                    @error('reason')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    <label class="mt-4 flex items-start gap-2 text-sm text-red-900"><input type="checkbox" name="confirm_delete" value="1" required @checked(old('confirm_delete'))> I confirm this registration should be declined and the account deleted. Its records will be archived.</label>
                    @error('confirm_delete')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    <button class="mt-3 w-full rounded-xl bg-red-600 px-4 py-3 font-semibold text-white hover:bg-red-700">Decline, Archive & Delete Account</button>
                </form>
            </div>
        @elseif($student->user->registration_declined_at)
            <div class="rounded-3xl border border-red-200 bg-red-50 p-6 shadow-sm">
                <h2 class="font-bold text-red-900">Registration declined</h2>
                <p class="mt-2 text-sm text-red-700">The student was notified by email on {{ $student->user->registration_declined_at->format('M j, Y g:i A') }}.</p>
                <p class="mt-3 text-sm font-semibold text-red-900">Reason</p>
                <p class="mt-1 whitespace-pre-line text-sm text-red-800">{{ $student->user->registration_decline_reason }}</p>
                <form method="post" action="{{ route('admin.students.destroy', $student) }}" onsubmit="return confirm('Delete this declined account and archive its records?')" class="mt-5">
                    @csrf @method('DELETE')
                    <button class="w-full rounded-xl bg-red-600 px-4 py-3 font-semibold text-white hover:bg-red-700">Archive & Delete Declined Account</button>
                </form>
            </div>
        @endif
        <div class="order-first rounded-3xl border border-emerald-100 bg-emerald-50/60 p-6 shadow-sm">
            <p class="text-sm font-semibold text-emerald-800">Total excuse requests</p><p class="mt-2 text-4xl font-bold text-[#123A63]">{{ $student->requests_count }}</p>
        </div>
        @unless($student->user->registration_declined_at)
        <form method="post" action="{{ route('admin.students.status', $student) }}" onsubmit="return confirm('{{ $student->user->is_active ? 'Deactivate' : 'Activate' }} this student account?')" class="hidden rounded-3xl border border-slate-200 bg-white p-6 shadow-sm transition-shadow hover:shadow-md">
            @csrf @method('PATCH')
            <h2 class="font-bold text-slate-900">Account access</h2>
            <p class="mt-2 text-sm text-slate-500">{{ $student->user->is_active ? 'Deactivation prevents this student from accessing protected pages.' : 'Activation restores access to the student portal.' }}</p>
            <button class="mt-5 w-full rounded-xl px-4 py-3 font-semibold text-white {{ $student->user->is_active ? 'bg-[#B3262E]' : 'bg-emerald-600' }}">{{ $student->user->is_active ? 'Deactivate Account' : 'Activate Account' }}</button>
        </form>
        @endunless
        @unless($student->user->registration_declined_at)
        <form method="post" action="{{ route('admin.students.destroy', $student) }}" onsubmit="return confirm('Archive this account and its records, then remove the account?')" class="hidden rounded-3xl border border-red-200 bg-red-50 p-6 shadow-sm">
            @csrf @method('DELETE')
            <h2 class="font-bold text-red-900">Delete student</h2>
            <p class="mt-2 text-sm text-red-700">The account and linked records will be archived before removal.</p>
            <button class="mt-5 w-full rounded-xl bg-[#B3262E] px-4 py-3 font-semibold text-white hover:bg-red-800">Archive & Delete Student</button>
        </form>
        @endunless
    </aside>

<section id="request-history" class="mt-6 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm lg:mr-[344px]">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-5">
        <div>
            <h2 class="text-lg font-bold text-[#123A63]">Excuse Request History</h2>
            <p class="mt-1 text-sm text-slate-500">All previous and current requests grouped by academic year and semester.</p>
        </div>
        <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-bold text-slate-700">{{ $student->requests_count }} total</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr><th class="px-5 py-3">Reference</th><th class="px-5 py-3">Attendance date</th><th class="px-5 py-3">Classes</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"><span class="sr-only">Action</span></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($requestGroups as $periodRequests)
                    <tr class="bg-emerald-50">
                        <th colspan="5" scope="rowgroup" class="px-5 py-3 font-semibold text-[#123A63]">{{ $periodRequests->first()->academicYear?->name ?? 'Unknown academic year' }} &mdash; {{ $periodRequests->first()->semester?->name ?? 'Unknown semester' }}</th>
                    </tr>
                    @foreach($periodRequests as $item)
                    @php($historySubjects = $item->subjects->isNotEmpty() ? $item->subjects : collect([$item->subject]))
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-4 font-semibold text-[#123A63]">{{ $item->reference_number ?? 'Awaiting reference' }}<span class="mt-1 block text-xs font-normal text-slate-500">Submitted {{ $item->submitted_at?->format('M d, Y') ?? '—' }}</span></td>
                        <td class="px-5 py-4 text-slate-800">{{ ucfirst($item->attendance_type ?? 'absent') }} {{ $item->absence_date->format('M d, Y') }}</td>
                        <td class="px-5 py-4 text-slate-700">{{ $historySubjects->count() }} {{ Str::plural('class', $historySubjects->count()) }}</td>
                        <td class="px-5 py-4">@include('requests._badge', ['status' => $item->status])</td>
                        <td class="px-5 py-4 text-right"><a href="{{ route('requests.show', $item) }}" class="inline-flex rounded-lg border border-slate-200 px-3 py-2 font-semibold text-[#245B8E] hover:bg-slate-50">View</a></td>
                    </tr>
                    @endforeach
                @empty
                    <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400">This student has no excuse requests.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4">{{ $requests->links() }}</div>
</section>
</div>
@endsection
