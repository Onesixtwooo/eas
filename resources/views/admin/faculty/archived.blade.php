@extends('layouts.app')
@section('title', 'Archived Faculty')
@section('content')
<div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <a href="{{ route('admin.faculty.index') }}" class="text-sm font-semibold text-emerald-700">&larr; Back to active faculty</a>
        <p class="mt-4 text-sm font-semibold uppercase tracking-widest text-[#245B8E]">Administration</p>
        <h1 class="mt-1 text-3xl font-bold text-slate-900">Archived Faculty</h1>
        <p class="mt-2 text-slate-500">Faculty removed from the active list. Historical requests and issued slips remain available.</p>
    </div>
    <span class="w-fit rounded-full bg-slate-200 px-4 py-2 text-sm font-bold text-slate-700">{{ $faculty->total() }} archived</span>
</div>

<form method="get" class="mt-7 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row">
    <input name="search" value="{{ request('search') }}" placeholder="Search archived faculty, employee number, or email..." class="min-w-0 flex-1">
    <button class="rounded-xl bg-[#14532d] px-6 py-3 font-semibold text-white sm:py-0">Search</button>
    @if(request()->filled('search'))
        <a href="{{ route('admin.faculty.archived') }}" class="grid place-items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-slate-600">Clear</a>
    @endif
</form>

<div class="mt-5 space-y-3 sm:hidden">
    @forelse($faculty as $member)
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="font-semibold text-slate-900">{{ $member->display_name }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $member->employee_number ?: 'No employee number' }}</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">Archived</span>
            </div>
            <dl class="mt-4 space-y-3 border-t border-slate-100 pt-4 text-sm">
                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Designation</dt><dd class="mt-1 text-slate-700">{{ $member->designation }}</dd></div>
                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Portal account</dt><dd class="mt-1 break-all text-slate-700">{{ $member->user_id ? $member->user->email : 'No login account' }}</dd></div>
                <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Archived on</dt><dd class="mt-1 text-slate-700">{{ $member->archived_at->format('M j, Y g:i A') }}</dd></div>
            </dl>
            <form method="post" action="{{ route('admin.faculty.restore', $member) }}" class="mt-4" onsubmit="return confirm('Restore this faculty member to the active list?')">
                @csrf @method('PATCH')
                <button class="w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Restore faculty</button>
            </form>
        </article>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white px-6 py-14 text-center text-slate-500 shadow-sm">No archived faculty found.</div>
    @endforelse
</div>

<div class="mt-5 hidden overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm sm:block">
    <table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
            <tr><th class="px-5 py-4">Faculty</th><th class="px-5 py-4">Designation</th><th class="px-5 py-4">Portal account</th><th class="px-5 py-4">Archived on</th><th class="px-5 py-4">Status</th><th class="px-5 py-4 text-right">Actions</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($faculty as $member)
                <tr>
                    <td class="px-5 py-4"><p class="font-semibold text-slate-900">{{ $member->display_name }}</p><p class="text-xs text-slate-500">{{ $member->employee_number ?: 'No employee number' }}</p></td>
                    <td class="px-5 py-4 text-slate-600">{{ $member->designation }}</td>
                    <td class="px-5 py-4">{{ $member->user_id ? $member->user->email : 'No login account' }}</td>
                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $member->archived_at->format('M j, Y g:i A') }}</td>
                    <td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">Archived</span></td>
                    <td class="px-5 py-4 text-right">
                        <form method="post" action="{{ route('admin.faculty.restore', $member) }}" onsubmit="return confirm('Restore this faculty member to the active list?')">
                            @csrf @method('PATCH')
                            <button class="rounded-lg border border-emerald-300 px-3 py-2 font-semibold text-emerald-700 hover:bg-emerald-50">Restore</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-6 py-16 text-center text-slate-500">No archived faculty found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-5">{{ $faculty->links() }}</div>
@endsection
