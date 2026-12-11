@extends('layouts.app')

@section('title', 'Profile')

@section('content')
<div class="mx-auto max-w-5xl">
    <div>
        <p class="text-sm font-semibold uppercase tracking-widest text-[#245B8E]">Account</p>
        <h1 class="mt-1 text-3xl font-bold text-slate-900">Your Profile</h1>
        <p class="mt-2 text-slate-500">Review your account information and keep your sign-in details secure.</p>
    </div>

    <div class="mt-7 grid gap-6 lg:grid-cols-[.8fr_1.2fr]">
        <aside class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid size-20 place-items-center rounded-2xl bg-[#123A63] text-3xl font-bold text-white">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
            <h2 class="mt-5 text-xl font-bold text-slate-900">{{ $user->name }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $user->email }}</p>
            <span class="mt-4 inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-[#245B8E]">{{ str_replace('_', ' ', $user->role) }}</span>

            <dl class="mt-6 divide-y divide-slate-100 border-t border-slate-100 text-sm">
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Account status</dt><dd class="font-semibold text-emerald-700">{{ $user->is_active ? 'Active' : 'Disabled' }}</dd></div>
                @if($user->student)
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Student number</dt><dd class="text-right font-semibold text-slate-800">{{ $user->student->student_number }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Student status</dt><dd class="text-right font-semibold text-slate-800">{{ ucfirst($user->student->student_type ?? 'regular') }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Course</dt><dd class="text-right font-semibold text-slate-800">{{ $user->student->course?->code ?? 'Not assigned' }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Year and section</dt><dd class="text-right font-semibold text-slate-800">Year {{ $user->student->year_level }}{{ $user->student->section ? ' – '.$user->student->section->name : '' }}</dd></div>
                @elseif($user->faculty)
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Employee number</dt><dd class="text-right font-semibold text-slate-800">{{ $user->faculty->employee_number ?: 'Not assigned' }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Designation</dt><dd class="text-right font-semibold text-slate-800">{{ $user->faculty->designation }}</dd></div>
                @endif
                <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Member since</dt><dd class="text-right font-semibold text-slate-800">{{ $user->created_at->format('F Y') }}</dd></div>
            </dl>
        </aside>

        <div class="space-y-6">
            <form method="post" action="{{ route('profile.update') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                @csrf @method('PUT')
                <h2 class="text-lg font-bold text-slate-900">Personal details</h2>
                <p class="mt-1 text-sm text-slate-500">Update your name. Contact an administrator if your email address needs to change.</p>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div><label for="name">Full name</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">@error('name', 'details')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                    <div><span class="mb-2 block text-sm font-medium text-slate-700">Email address</span><p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-700">{{ $user->email }}</p></div>
                </div>
                <div class="mt-5 flex justify-end border-t pt-5"><button class="rounded-xl bg-[#123A63] px-5 py-3 font-semibold text-white hover:bg-[#0d2d4e]">Save Details</button></div>
            </form>

            @if($user->student)
                <section x-data="{ previewOpen: false }" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Assessment form</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $currentAcademicYear && $currentSemester ? $currentAcademicYear->name.' · '.$currentSemester->name : 'The academic period is not configured.' }}</p>
                        </div>
                        @if($currentAssessmentForm)
                            <button type="button" @click="previewOpen = true" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-[#245B8E] hover:bg-slate-50">View current form</button>
                        @endif
                    </div>

                    @if($currentAssessmentForm)
                        @php($assessmentStatus = $currentAssessmentForm->status)
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4 {{ $assessmentStatus === 'approved' ? 'border-emerald-200 bg-emerald-50' : ($assessmentStatus === 'not_approved' ? 'border-red-200 bg-red-50' : 'border-amber-200 bg-amber-50') }}">
                            <div>
                                <p class="text-sm font-bold {{ $assessmentStatus === 'approved' ? 'text-emerald-800' : ($assessmentStatus === 'not_approved' ? 'text-red-800' : 'text-amber-900') }}">{{ $assessmentStatus === 'approved' ? 'Approved' : ($assessmentStatus === 'not_approved' ? 'Not approved' : 'Pending approval') }}</p>
                                <p class="mt-1 max-w-md truncate text-xs {{ $assessmentStatus === 'approved' ? 'text-emerald-700' : ($assessmentStatus === 'not_approved' ? 'text-red-700' : 'text-amber-700') }}">{{ $currentAssessmentForm->original_name }}</p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $assessmentStatus === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($assessmentStatus === 'not_approved' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">{{ $assessmentStatus === 'approved' ? 'Verified' : ($assessmentStatus === 'not_approved' ? 'Review failed' : 'Under review') }}</span>
                        </div>

                        <div id="assessment-form-preview" x-cloak x-show="previewOpen" @keydown.escape.window="previewOpen = false" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 p-4 sm:p-8" role="dialog" aria-modal="true" aria-labelledby="assessment-preview-title">
                            <div @click.outside="previewOpen = false" class="mx-auto w-full max-w-4xl overflow-hidden rounded-3xl bg-white shadow-2xl">
                                <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                                    <div><p class="text-xs font-bold uppercase tracking-widest text-[#245B8E]">Assessment form</p><h3 id="assessment-preview-title" class="mt-1 text-lg font-bold text-slate-900">{{ $currentAssessmentForm->original_name }}</h3></div>
                                    <button type="button" @click="previewOpen = false" class="grid size-9 place-items-center rounded-full text-2xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Close">&times;</button>
                                </div>
                                <div class="grid min-h-72 place-items-center bg-slate-100 p-4 sm:p-6"><img src="{{ route('profile.assessment-form.show') }}" alt="Your submitted assessment form" class="max-h-[70vh] max-w-full rounded-lg bg-white object-contain shadow-sm"></div>
                            </div>
                        </div>
                    @else
                        <form method="post" action="{{ route('profile.assessment-form.update') }}" enctype="multipart/form-data" class="mt-5">
                            @csrf @method('PUT')
                            <div>
                                <label for="assessment_form">Add assessment form</label>
                                <input id="assessment_form" type="file" name="assessment_form" accept="image/jpeg,image/png" required class="mt-2 bg-white">
                                <p class="mt-2 text-xs text-slate-500">JPG or PNG, up to 5 MB. The image must be clear and at least 100 × 100 pixels.</p>
                                @error('assessment_form', 'assessment')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="mt-5 flex justify-end border-t pt-5"><button class="rounded-xl bg-[#123A63] px-5 py-3 font-semibold text-white hover:bg-[#0d2d4e]">Upload Form</button></div>
                        </form>
                    @endif

                    @if($assessmentHistory->count() > ($currentAssessmentForm ? 1 : 0))
                        <div class="mt-5 border-t pt-5">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Previous submissions</p>
                            <div class="mt-3 space-y-2">
                                @foreach($assessmentHistory->reject(fn ($form) => $currentAssessmentForm && $form->id === $currentAssessmentForm->id) as $pastForm)
                                    <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm"><span class="font-medium text-slate-700">{{ $pastForm->academicYear->name }} · {{ $pastForm->semester->name }}</span><span class="text-xs font-bold {{ $pastForm->status === 'approved' ? 'text-emerald-700' : ($pastForm->status === 'not_approved' ? 'text-red-700' : 'text-amber-700') }}">{{ $pastForm->status === 'approved' ? 'Approved' : ($pastForm->status === 'not_approved' ? 'Not approved' : 'Pending') }}</span></div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>
            @endif

            <section x-data="passwordSecurityModal({
                open: @js($errors->getBag('password')->any()),
                step: @js($errors->getBag('password')->has('password') ? 'password' : 'request'),
                initialError: @js($errors->getBag('password')->first('otp'))
            })" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-4">
                        <div class="grid size-12 shrink-0 place-items-center rounded-2xl bg-blue-50 text-[#123A63]">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" class="size-6" stroke="currentColor" stroke-width="1.8"><path d="M12 3 5 6v5c0 4.6 2.9 8 7 10 4.1-2 7-5.4 7-10V6l-7-3Z"/><path d="m9.5 12 1.7 1.7 3.6-4"/></svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Security and login</h2>
                            <p class="mt-1 text-sm leading-6 text-slate-500">Protect your account with a strong password. A verification code is required before it can be changed.</p>
                            <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-emerald-700">Password protected</p>
                        </div>
                    </div>
                    <button type="button" @click="open = true" class="shrink-0 rounded-xl border border-[#123A63] px-5 py-3 font-semibold text-[#123A63] hover:bg-blue-50">Change password</button>
                </div>

                <div x-cloak x-show="open" @keydown.escape.window="open = false" class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/60 p-4 sm:p-8" role="dialog" aria-modal="true" aria-labelledby="password-modal-title">
                    <div @click.outside="open = false" class="mx-auto mt-[8vh] w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl">
                        <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[.18em] text-[#245B8E]">Account security</p>
                                <h2 id="password-modal-title" class="mt-1 text-xl font-bold text-slate-900">Change your password</h2>
                            </div>
                            <button type="button" @click="open = false" class="grid size-9 place-items-center rounded-full text-2xl text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Close">&times;</button>
                        </div>

                        <div class="p-6">
                            <div class="mb-6 flex items-center gap-2" aria-label="Password change progress">
                                <span class="grid size-7 place-items-center rounded-full text-xs font-bold" :class="step === 'request' ? 'bg-[#123A63] text-white' : 'bg-emerald-600 text-white'">1</span>
                                <span class="h-0.5 flex-1" :class="step === 'password' ? 'bg-emerald-500' : 'bg-slate-200'"></span>
                                <span class="grid size-7 place-items-center rounded-full text-xs font-bold" :class="step === 'password' ? 'bg-[#123A63] text-white' : 'bg-slate-100 text-slate-400'">2</span>
                            </div>

                            <div x-show="step === 'request'">
                                <h3 class="font-bold text-slate-900">Verify your identity</h3>
                                <p class="mt-2 text-sm leading-6 text-slate-500">We’ll email a six-digit verification code to <strong class="text-slate-700">{{ $user->email }}</strong>. The code expires after 10 minutes.</p>

                                <div x-show="codeSent" x-cloak class="mt-5">
                                    <label for="password_otp">Verification code</label>
                                    <input id="password_otp" x-model="otp" @input="otp = otp.replace(/\D/g, '').slice(0, 6)" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="Enter the 6-digit code" class="mt-2 text-center text-xl tracking-[.3em]">
                                </div>

                                <p x-show="message" x-text="message" class="mt-4 rounded-xl p-3 text-sm" :class="hasError ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'"></p>

                                <div class="mt-6 flex flex-col-reverse gap-3 border-t pt-5 sm:flex-row sm:justify-end">
                                    <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-3 font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                                    <button x-show="!codeSent" type="button" @click="sendCode" :disabled="busy" class="rounded-xl bg-[#123A63] px-5 py-3 font-semibold text-white hover:bg-[#245B8E] disabled:cursor-wait disabled:opacity-60" x-text="busy ? 'Sending…' : 'Send verification code'"></button>
                                    <button x-show="codeSent" type="button" @click="verifyCode" :disabled="busy || otp.length !== 6" class="rounded-xl bg-[#123A63] px-5 py-3 font-semibold text-white hover:bg-[#245B8E] disabled:cursor-not-allowed disabled:opacity-50" x-text="busy ? 'Verifying…' : 'Verify code'"></button>
                                </div>
                                <button x-show="codeSent" type="button" @click="sendCode" :disabled="busy" class="mt-4 w-full text-center text-sm font-semibold text-[#245B8E] hover:underline disabled:opacity-50">Send a new code</button>
                            </div>

                            <form x-cloak x-show="step === 'password'" method="post" action="{{ route('profile.password.update') }}">
                                @csrf @method('PUT')
                                <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-medium text-emerald-800">Email verified. Create your new password below.</div>
                                <div class="space-y-5">
                                    <div><label for="password">New password</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters">@error('password', 'password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror</div>
                                    <div><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="Enter the password again"></div>
                                </div>
                                <div class="mt-6 flex flex-col-reverse gap-3 border-t pt-5 sm:flex-row sm:justify-end">
                                    <button type="button" @click="open = false" class="rounded-xl border border-slate-200 px-5 py-3 font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
                                    <button class="rounded-xl bg-[#B3262E] px-5 py-3 font-semibold text-white hover:bg-red-800">Update password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
<script>
function passwordSecurityModal(config) {
    return {
        open: config.open,
        step: config.step,
        codeSent: false,
        otp: '',
        busy: false,
        message: config.initialError || '',
        hasError: Boolean(config.initialError),
        async request(url, body = {}) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': @js(csrf_token())
                },
                credentials: 'same-origin',
                body: JSON.stringify(body)
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(data.errors?.otp?.[0] || data.message || 'Unable to complete the request.');
            return data;
        },
        async sendCode() {
            this.busy = true;
            this.message = '';
            try {
                const data = await this.request(@js(route('profile.password.otp.send')));
                this.codeSent = true;
                this.otp = '';
                this.hasError = false;
                this.message = data.message;
                this.$nextTick(() => document.getElementById('password_otp')?.focus());
            } catch (error) {
                this.hasError = true;
                this.message = error.message;
            } finally {
                this.busy = false;
            }
        },
        async verifyCode() {
            this.busy = true;
            this.message = '';
            try {
                await this.request(@js(route('profile.password.otp.verify')), { otp: this.otp });
                this.hasError = false;
                this.step = 'password';
                this.$nextTick(() => document.getElementById('password')?.focus());
            } catch (error) {
                this.hasError = true;
                this.message = error.message;
            } finally {
                this.busy = false;
            }
        }
    };
}
</script>
@endsection
