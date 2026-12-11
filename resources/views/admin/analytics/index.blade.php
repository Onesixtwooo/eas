@extends('layouts.app')
@section('title', 'Analytics')
@section('content')
@php
    $topReason = $reasonStats->first();
    $monthlyMax = max(1, (int) $reasonMonthly->max('total'));
@endphp

<div class="mx-auto max-w-7xl">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.22em] text-emerald-700">Administration</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Student & Request Analytics</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">Monitor attendance risk, request patterns, subjects, instructors, and excuse reasons for the selected academic period.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="self-start rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-[#123A63] shadow-sm hover:bg-slate-50">Dashboard overview</a>
    </div>

    <form method="get" class="mt-7 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-[1fr_1fr_.7fr_1fr_.7fr_auto] xl:items-end">
            <div><label for="academic-year">Academic year</label><select id="academic-year" name="academic_year_id">@foreach($academicYears as $year)<option value="{{ $year->id }}" @selected($academicYearId === $year->id)>{{ $year->name }}{{ $year->is_current ? ' (Current)' : '' }}</option>@endforeach</select></div>
            <div><label for="semester">Semester</label><select id="semester" name="semester_id">@foreach($semesters as $semester)<option value="{{ $semester->id }}" @selected($semesterId === $semester->id)>{{ \App\Models\Semester::LABELS[$semester->number()] }}{{ $semester->is_current ? ' (Current)' : '' }}</option>@endforeach</select></div>
            <div><label for="analytics-year">Year level</label><select id="analytics-year" name="year_level"><option value="">All years</option>@foreach(range(1, 5) as $year)<option value="{{ $year }}" @selected($yearLevel === $year)>Year {{ $year }}</option>@endforeach</select></div>
            <div><label for="analytics-block">Block</label><select id="analytics-block" name="section_id"><option value="">All blocks</option>@foreach($sections as $section)<option value="{{ $section->id }}" @selected($sectionId === $section->id)>{{ $section->course->code }} {{ $section->year_level }}-{{ $section->name }}</option>@endforeach</select></div>
            <div><label for="risk-threshold">Risk threshold</label><input id="risk-threshold" type="number" name="risk_threshold" min="2" max="20" value="{{ $riskThreshold }}"><p class="mt-1 text-xs text-slate-400">2–20 incidents</p></div>
            <button class="rounded-xl bg-[#123A63] px-5 py-3 font-bold text-white hover:bg-[#245B8E]">Apply filters</button>
        </div>
    </form>

    <nav class="mt-5 flex gap-2 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-sm" aria-label="Analytics sections">
        <a href="#attendance-risk" class="whitespace-nowrap rounded-xl bg-red-50 px-4 py-2.5 text-sm font-bold text-red-700 hover:bg-red-100">Attendance Risk</a>
        <a href="#subject-instructor" class="whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-100">Subjects & Instructors</a>
        <a href="#reason-analysis" class="whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-100">Reason Analysis</a>
    </nav>

    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Analytics summary">
        @foreach([
            ['Filed requests', $requests->count(), 'Excludes drafts and cancelled requests', 'bg-blue-50 text-blue-700'],
            ['Students represented', $requests->pluck('student_id')->unique()->count(), 'Unique students in the selected period', 'bg-violet-50 text-violet-700'],
            ['At-risk students', $atRiskStudents->count(), 'At least '.$riskThreshold.' attendance incidents', 'bg-red-50 text-red-700'],
            ['Most common reason', $topReason['name'] ?? 'No data', $topReason ? $topReason['requests'].' filed requests' : 'No reasons recorded', 'bg-emerald-50 text-emerald-700'],
        ] as [$label, $value, $description, $color])
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm font-semibold text-slate-500">{{ $label }}</p><p class="mt-2 truncate text-2xl font-bold text-slate-950" title="{{ $value }}">{{ is_numeric($value) ? number_format($value) : $value }}</p><p class="mt-3 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $color }}">{{ $description }}</p></article>
        @endforeach
    </section>

    <section id="attendance-risk" class="mt-7 scroll-mt-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between"><div><p class="text-xs font-bold uppercase tracking-widest text-red-600">Attendance monitoring</p><h2 class="mt-1 text-2xl font-bold text-slate-950">Attendance Risk</h2><p class="mt-1 text-sm text-slate-500">Distinct absence or late dates per student. Multi-subject slips count as one incident.</p></div><span class="self-start rounded-full bg-red-100 px-3 py-1.5 text-xs font-bold text-red-700">Threshold: {{ $riskThreshold }} incidents</span></div>

        <div class="mt-5 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4 sm:px-6"><h3 class="font-bold text-slate-900">Students requiring attention</h3><p class="mt-1 text-sm text-slate-500">Ranked by total absence and late incidents.</p></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Student</th><th class="px-5 py-4">Placement</th><th class="px-5 py-4 text-center">Absences</th><th class="px-5 py-4 text-center">Late</th><th class="px-5 py-4 text-center">Total</th><th class="px-5 py-4">Last incident</th><th class="px-5 py-4">Risk</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($studentRisk->take(20) as $risk)
                            <tr class="hover:bg-slate-50"><td class="px-5 py-4"><a href="{{ route('admin.students.show', $risk['student']) }}" class="font-bold text-[#123A63] hover:underline">{{ $risk['student']->user->name }}</a><span class="block text-xs text-slate-400">{{ $risk['student']->student_number }}</span></td><td class="px-5 py-4 text-slate-600">{{ $risk['student']->course?->code }} {{ $risk['student']->year_level }}-{{ $risk['student']->section?->name }}</td><td class="px-5 py-4 text-center font-bold text-red-600">{{ $risk['absences'] }}</td><td class="px-5 py-4 text-center font-bold text-amber-600">{{ $risk['late'] }}</td><td class="px-5 py-4 text-center text-lg font-black text-slate-900">{{ $risk['total'] }}</td><td class="px-5 py-4 text-slate-500">{{ $risk['last_incident']?->format('M d, Y') }}</td><td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $risk['is_at_risk'] ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $risk['is_at_risk'] ? 'At risk' : 'Monitor' }}</span></td></tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-400">No attendance incidents match these filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            @foreach([['Incidents by year level', $yearBreakdown], ['Incidents by block', $blockBreakdown]] as [$title, $breakdown])
                <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h3 class="font-bold text-slate-900">{{ $title }}</h3><div class="mt-5 space-y-4">@forelse($breakdown as $row)<div><div class="flex items-center justify-between gap-3 text-sm"><span class="font-semibold text-slate-700">{{ $row['name'] }}</span><span class="text-slate-500">{{ $row['students'] }} students · <b class="text-slate-900">{{ $row['total'] }}</b> incidents</span></div><div class="mt-2 flex h-2 overflow-hidden rounded-full bg-slate-100">@php($denominator = max(1, $row['total']))<span class="bg-red-500" style="width: {{ ($row['absences'] / $denominator) * 100 }}%"></span><span class="bg-amber-400" style="width: {{ ($row['late'] / $denominator) * 100 }}%"></span></div><div class="mt-1 flex gap-4 text-[11px] text-slate-400"><span>{{ $row['absences'] }} absent</span><span>{{ $row['late'] }} late</span></div></div>@empty<p class="py-8 text-center text-sm text-slate-400">No data available.</p>@endforelse</div></div>
            @endforeach
        </div>
    </section>

    <section id="subject-instructor" class="mt-10 scroll-mt-6">
        <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Workload & performance</p><h2 class="mt-1 text-2xl font-bold text-slate-950">Subject and Instructor Analytics</h2><p class="mt-1 text-sm text-slate-500">Request volume, student reach, acknowledgement, completion, and instructor handling time.</p>
        <div class="mt-5 grid gap-6 xl:grid-cols-2">
            <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm"><div class="border-b px-5 py-4"><h3 class="font-bold text-slate-900">Requests by subject</h3></div><div class="overflow-x-auto"><table class="w-full min-w-[600px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-4">Subject</th><th class="px-5 py-4 text-center">Requests</th><th class="px-5 py-4 text-center">Students</th><th class="px-5 py-4 text-center">Approved</th><th class="px-5 py-4 text-center">Completed</th></tr></thead><tbody class="divide-y">@forelse($subjectStats as $row)<tr><td class="px-5 py-4"><b class="text-[#123A63]">{{ $row['subject']->code }}</b><span class="mt-1 block max-w-60 truncate text-xs text-slate-500" title="{{ $row['subject']->name }}">{{ $row['subject']->name }}</span></td><td class="px-5 py-4 text-center font-bold">{{ $row['requests'] }}</td><td class="px-5 py-4 text-center">{{ $row['students'] }}</td><td class="px-5 py-4 text-center">{{ $row['approved'] }}</td><td class="px-5 py-4 text-center">{{ $row['completed'] }}</td></tr>@empty<tr><td colspan="5" class="px-6 py-12 text-center text-slate-400">No subject data available.</td></tr>@endforelse</tbody></table></div></div>
            <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm"><div class="border-b px-5 py-4"><h3 class="font-bold text-slate-900">Instructor performance</h3><p class="mt-1 text-xs text-slate-500">Rates use requests already approved for instructor handling.</p></div><div class="overflow-x-auto"><table class="w-full min-w-[680px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-4">Instructor</th><th class="px-5 py-4 text-center">Assigned</th><th class="px-5 py-4 text-center">Acknowledged</th><th class="px-5 py-4 text-center">Completed</th><th class="px-5 py-4">Avg. handling</th></tr></thead><tbody class="divide-y">@forelse($instructorStats as $row)<tr><td class="px-5 py-4 font-bold text-slate-800">{{ $row['faculty']->display_name }}</td><td class="px-5 py-4 text-center">{{ $row['requests'] }}</td><td class="px-5 py-4 text-center font-bold text-violet-700">{{ $row['acknowledgement_rate'] }}%</td><td class="px-5 py-4 text-center font-bold text-emerald-700">{{ $row['completion_rate'] }}%</td><td class="px-5 py-4 text-slate-600">@if($row['average_minutes'] === null) — @elseif($row['average_minutes'] < 60) {{ $row['average_minutes'] }} min @elseif($row['average_minutes'] < 1440) {{ round($row['average_minutes'] / 60, 1) }} hrs @else {{ round($row['average_minutes'] / 1440, 1) }} days @endif</td></tr>@empty<tr><td colspan="5" class="px-6 py-12 text-center text-slate-400">No instructor data available.</td></tr>@endforelse</tbody></table></div></div>
        </div>
    </section>

    <section id="reason-analysis" class="mb-8 mt-10 scroll-mt-6">
        <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Excuse patterns</p><h2 class="mt-1 text-2xl font-bold text-slate-950">Reason Analysis</h2><p class="mt-1 text-sm text-slate-500">Common reasons, student reach, monthly activity, and decision outcomes.</p>
        <div class="mt-5 grid gap-6 xl:grid-cols-[1.15fr_.85fr]">
            <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm"><div class="overflow-x-auto"><table class="w-full min-w-[650px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-4">Reason</th><th class="px-5 py-4 text-center">Requests</th><th class="px-5 py-4 text-center">Students</th><th class="px-5 py-4 text-center">Approval rate</th><th class="px-5 py-4 text-center">Rejection rate</th></tr></thead><tbody class="divide-y">@forelse($reasonStats as $row)<tr><td class="px-5 py-4 font-bold text-slate-800">{{ $row['name'] }}</td><td class="px-5 py-4 text-center font-bold">{{ $row['requests'] }}</td><td class="px-5 py-4 text-center">{{ $row['students'] }}</td><td class="px-5 py-4 text-center"><span class="font-bold text-emerald-700">{{ $row['approval_rate'] === null ? '—' : $row['approval_rate'].'%' }}</span></td><td class="px-5 py-4 text-center"><span class="font-bold text-red-600">{{ $row['rejection_rate'] === null ? '—' : $row['rejection_rate'].'%' }}</span></td></tr>@empty<tr><td colspan="5" class="px-6 py-12 text-center text-slate-400">No reason data available.</td></tr>@endforelse</tbody></table></div></div>
            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h3 class="font-bold text-slate-900">Reasons by month</h3><p class="mt-1 text-sm text-slate-500">Top five reasons across the latest six months in this selection.</p><div class="mt-6 space-y-5">@foreach($reasonMonthly as $month)<div><div class="flex items-center justify-between text-sm"><span class="font-bold text-slate-700">{{ $month['label'] }}</span><span class="text-slate-500">{{ $month['total'] }} requests</span></div><div class="mt-2 h-3 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ ($month['total'] / $monthlyMax) * 100 }}%"></div></div>@if($month['total'])<p class="mt-2 line-clamp-2 text-xs text-slate-400">@foreach($month['reasons'] as $reason => $count)@if($count){{ $reason }}: {{ $count }}{{ !$loop->last ? ' · ' : '' }}@endif @endforeach</p>@endif</div>@endforeach</div></div>
        </div>
    </section>
</div>
@endsection
