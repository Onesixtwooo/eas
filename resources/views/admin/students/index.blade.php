@extends('layouts.app')

@section('title', 'Students')

@section('content')
<div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <p class="text-sm font-semibold uppercase tracking-widest text-[#245B8E]">Administration</p>
        <h1 class="mt-1 text-3xl font-bold text-slate-900">Students</h1>
        <p class="mt-2 text-slate-500">View and manage registered student accounts.</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.account-archives.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-center font-semibold text-[#123A63]">Account Archives</a>
        <a href="{{ route('admin.students.create') }}" class="rounded-xl bg-[#123A63] px-5 py-3 text-center font-semibold text-white hover:bg-[#245B8E]">+ Add Student</a>
    </div>
</div>

<div class="mt-7 grid gap-4 sm:grid-cols-4">
    @foreach([
        ['All Students', $summary['total'], 'bg-blue-50 text-blue-700'],
        ['Pending Verification', $summary['pending'], 'bg-amber-50 text-amber-700'],
        ['Active Accounts', $summary['active'], 'bg-emerald-50 text-emerald-700'],
        ['Inactive Accounts', $summary['inactive'], 'bg-red-50 text-red-700'],
    ] as [$label, $count, $color])
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <div><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-bold text-slate-900">{{ $count }}</p></div>
                <span class="grid size-11 place-items-center rounded-xl {{ $color }}">♟</span>
            </div>
        </div>
    @endforeach
</div>

<form method="get" class="mt-6 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-2 xl:grid-cols-[minmax(260px,1fr)_170px_240px_190px_auto]">
    <input name="search" value="{{ request('search') }}" placeholder="Search ID, name, or email…" class="md:col-span-2 xl:col-span-1">

    <select name="year_level" aria-label="Filter by year level">
        <option value="">All year levels</option>
        @foreach($yearLevels as $yearLevel)
            <option value="{{ $yearLevel }}" @selected((string) request('year_level') === (string) $yearLevel)>Year {{ $yearLevel }}</option>
        @endforeach
    </select>

    <select name="section_id" aria-label="Filter by block">
        <option value="">All blocks</option>
        @foreach($sections as $section)
            <option value="{{ $section->id }}" @selected(request('section_id') == $section->id)>
                {{ $section->course->code }} — Year {{ $section->year_level }}, Block {{ $section->name }}
            </option>
        @endforeach
    </select>

    <select name="status" aria-label="Filter by account status">
        <option value="">All statuses</option>
        <option value="active" @selected(request('status') === 'active')>Active</option>
        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
        <option value="pending" @selected(request('status') === 'pending')>Pending verification</option>
        <option value="declined" @selected(request('status') === 'declined')>Declined registration</option>
    </select>

    <div class="flex gap-2 md:col-span-2 xl:col-span-1">
        <button class="flex-1 rounded-xl bg-[#14532d] px-6 py-3 font-semibold text-white transition hover:bg-[#166534] xl:flex-none">Filter</button>
        @if(request()->hasAny(['search', 'year_level', 'section_id', 'status']))
            <a href="{{ route('admin.students.index') }}" class="grid place-items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Clear</a>
        @endif
    </div>
</form>

<div class="mt-5" x-data="{ selected: [], allIds: @js($students->pluck('id')->values()), toggleAll(event) { this.selected = event.target.checked ? [...this.allIds] : [] } }">
    <form id="bulk-action-form" method="post" action="{{ route('admin.students.bulk-deactivate') }}" class="mb-3 flex min-h-11 flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2" x-show="selected.length > 0" x-cloak onsubmit="return confirm(event.submitter?.value === 'DELETE' ? 'Archive selected accounts and their linked records?' : 'Deactivate the selected student accounts?')">
        @csrf
        <p class="text-sm font-semibold text-slate-700"><span x-text="selected.length"></span> student(s) selected</p>
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-100">Deactivate Selected</button>
            <button type="submit" formaction="{{ route('admin.students.bulk-destroy') }}" name="_method" value="DELETE" class="rounded-lg bg-[#B3262E] px-4 py-2 text-sm font-semibold text-white hover:bg-red-800">Archive Selected</button>
        </div>
    </form>
    @error('student_ids')<div class="mb-3 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ $message }}</div>@enderror
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="student-table-wrap overflow-x-auto">
        <table class="student-table w-full min-w-[900px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="w-12 px-5 py-4"><input type="checkbox" class="size-4 w-auto rounded" aria-label="Select all students on this page" @change="toggleAll($event)" :checked="allIds.length > 0 && selected.length === allIds.length"></th>
                    <th class="px-5 py-4">Student</th>
                    <th class="px-5 py-4">Course & Section</th>
                    <th class="px-5 py-4">Status</th>
                    <th class="px-5 py-4">Assessment form{{ $currentSemester ? ' · '.$currentSemester->name : '' }}</th>
                    <th class="px-5 py-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($students as $student)
                    <tr class="hover:bg-slate-50">
                        <td class="student-col-select px-5 py-4"><input form="bulk-action-form" type="checkbox" name="student_ids[]" value="{{ $student->id }}" x-model.number="selected" class="size-4 w-auto rounded" aria-label="Select {{ $student->user->name }}"></td>
                        <td class="student-col-identity px-5 py-4">
                            <div class="flex items-center gap-3">
                                <span class="relative grid size-10 shrink-0 place-items-center rounded-full bg-[#123A63] font-bold text-white">{{ strtoupper(substr($student->user->name, 0, 1)) }}<span data-presence-user="{{ $student->user_id }}" title="Offline" class="absolute -bottom-0.5 -right-0.5 size-3.5 rounded-full border-2 border-white bg-slate-300"></span></span>
                                <div><p class="font-semibold text-slate-900">{{ $student->user->name }}</p><p class="text-xs text-slate-500">{{ $student->user->email }}</p></div>
                            </div>
                        </td>
                        <td class="student-col-course px-5 py-4"><b>{{ $student->course->code }}</b><p class="text-xs text-slate-500">Year {{ $student->year_level }}, Section {{ $student->section->name }}</p></td>
                        <td class="student-col-status px-5 py-4">
                            @if($student->user->registration_declined_at)
                                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-800">Declined</span>
                            @elseif(! $student->user->registration_verified_at)
                                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">Pending verification</span>
                            @else
                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $student->user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">{{ $student->user->is_active ? 'Active' : 'Inactive' }}</span>
                            @endif
                        </td>
                        <td class="student-col-assessment px-5 py-4">
                            @php($assessment = $student->assessmentForms->first())
                            @if(! $assessment)
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">Not submitted</span>
                            @elseif($assessment->status === 'not_approved')
                                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-800">Not approved</span>
                            @elseif($assessment->status === 'approved')
                                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">Approved</span>
                            @else
                                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">Pending approval</span>
                            @endif
                        </td>
                        <td class="student-col-actions px-5 py-4">
                            <div class="flex flex-wrap justify-end gap-2">
                                <a href="{{ route('admin.students.show', $student) }}" class="rounded-lg border px-3 py-2 font-semibold text-[#245B8E] hover:bg-blue-50">View</a>
                                @if(! $student->user->registration_verified_at && ! $student->user->registration_declined_at)
                                    <form method="post" action="{{ route('admin.students.verify', $student) }}" onsubmit="return confirm('Verify this student registration and allow login?')">
                                        @csrf @method('PATCH')
                                        <button class="rounded-lg bg-emerald-600 px-3 py-2 font-semibold text-white hover:bg-emerald-700">Verify</button>
                                    </form>
                                @endif
                                @unless($student->user->registration_declined_at)
                                <form method="post" action="{{ route('admin.students.status', $student) }}" onsubmit="return confirm('{{ $student->user->is_active ? 'Deactivate' : 'Activate' }} this student account?')">
                                    @csrf @method('PATCH')
                                    <button class="rounded-lg px-3 py-2 font-semibold {{ $student->user->is_active ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">{{ $student->user->is_active ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                                @endunless
                                <form method="post" action="{{ route('admin.students.destroy', $student) }}" onsubmit="return confirm('Archive {{ addslashes($student->user->name) }} and linked records?')">
                                    @csrf @method('DELETE')
                                    <button class="rounded-lg border border-red-300 px-3 py-2 font-semibold text-red-700 hover:bg-red-50">Archive</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-16 text-center"><p class="font-semibold text-slate-700">No students found</p><p class="mt-1 text-sm text-slate-400">Try changing your search or filters.</p></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>

<div class="mt-5">{{ $students->links() }}</div>
<style>
@media (max-width: 767px) {
    .student-table-wrap {
        overflow: visible;
        background: #f8fafc;
    }
    .student-table {
        display: block;
        min-width: 0;
    }
    .student-table thead {
        display: none;
    }
    .student-table tbody {
        display: grid;
        gap: .75rem;
        padding: .75rem;
    }
    .student-table tbody tr {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        overflow: hidden;
        border: 1px solid #cbd5e1;
        border-radius: .85rem;
        background: #fff;
    }
    .student-table tbody td {
        display: block;
        min-width: 0;
        border: 0;
        padding: .8rem;
    }
    .student-col-select {
        display: grid !important;
        place-items: center;
        padding-right: 0 !important;
    }
    .student-col-identity {
        overflow-wrap: anywhere;
    }
    .student-col-course,
    .student-col-status,
    .student-col-assessment,
    .student-col-actions {
        grid-column: 1 / -1;
        border-top: 1px solid #e2e8f0 !important;
    }
    .student-col-course::before,
    .student-col-status::before,
    .student-col-assessment::before,
    .student-col-actions::before {
        display: block;
        margin-bottom: .4rem;
        color: #64748b;
        font-size: .65rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
    }
    .student-col-course::before { content: "Course & section"; }
    .student-col-status::before { content: "Status"; }
    .student-col-assessment::before { content: "Assessment form"; }
    .student-col-actions::before { content: "Actions"; }
    .student-col-actions > div {
        justify-content: flex-start;
    }
    .student-table td[colspan] {
        grid-column: 1 / -1;
    }
}
</style>
<script>
async function refreshStudentPresence() {
    if (document.hidden) return;
    try {
        const userIds = [...document.querySelectorAll('[data-presence-user]')].map(element => element.dataset.presenceUser);
        if (userIds.length === 0) return;
        const params = new URLSearchParams();
        userIds.forEach(id => params.append('user_ids[]', id));
        const response = await fetch(`${@json(route('realtime.presence'))}?${params}`, {headers: {'Accept': 'application/json'}, cache: 'no-store'});
        if (response.status === 401) return window.handleSessionExpiry(response);
        if (!response.ok) return;
        const online = new Set((await response.json()).online_user_ids.map(String));
        document.querySelectorAll('[data-presence-user]').forEach(element => {
            const isOnline = online.has(element.dataset.presenceUser);
            element.className = `absolute -bottom-0.5 -right-0.5 size-3.5 rounded-full border-2 border-white ${isOnline ? 'bg-emerald-500' : 'bg-slate-300'}`;
            element.title = isOnline ? 'Online' : 'Offline';
        });
    } catch (error) {}
}
refreshStudentPresence();
setInterval(refreshStudentPresence, 30000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshStudentPresence(); });
</script>
@endsection
