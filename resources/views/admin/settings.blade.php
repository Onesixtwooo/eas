@extends('layouts.app')
@section('title', 'System Settings')
@section('content')
@php
    $semesterLabel = $currentSemester ? \App\Models\Semester::LABELS[$currentSemester->number()] : 'Not configured';
    $academicYearLabel = $currentAcademicYear?->name ?? 'Not configured';
@endphp

<div class="mx-auto max-w-7xl">
    <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.22em] text-emerald-700">Administration</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">System settings</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Configure the active academic period, system access, and the information shown on official excuse slips.</p>
        </div>
        <div class="flex items-center gap-2 self-start rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-600 shadow-sm lg:self-auto">
            <span class="size-2 rounded-full {{ $maintenanceMode ? 'bg-amber-500' : 'bg-emerald-500' }}"></span>
            {{ $maintenanceMode ? 'Maintenance mode active' : 'System available' }}
        </div>
    </div>

    <section class="mt-7 overflow-hidden rounded-3xl bg-[#123A63] text-white shadow-lg shadow-slate-300/40">
        <div class="grid divide-y divide-white/10 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            <div class="p-5 sm:p-6">
                <p class="text-xs font-bold uppercase tracking-widest text-blue-200">Academic year</p>
                <p class="mt-2 text-xl font-bold">{{ $academicYearLabel }}</p>
                <p class="sr-only">Current academic year: {{ $academicYearLabel }}</p>
            </div>
            <div class="p-5 sm:p-6">
                <p class="text-xs font-bold uppercase tracking-widest text-blue-200">Active semester</p>
                <p class="mt-2 text-xl font-bold">{{ $semesterLabel }}</p>
                <p class="sr-only">Current semester: {{ $semesterLabel }}</p>
            </div>
            <div class="p-5 sm:p-6">
                <p class="text-xs font-bold uppercase tracking-widest text-blue-200">Portal access</p>
                <p class="mt-2 text-xl font-bold">{{ $maintenanceMode ? 'Administrators only' : 'All active users' }}</p>
            </div>
        </div>
    </section>

    <div class="mt-7 grid gap-6 xl:grid-cols-[minmax(0,1.25fr)_minmax(340px,.75fr)] xl:items-start">
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-6 py-5 sm:px-8">
                <div class="flex items-start gap-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-lg font-black text-[#123A63]">01</span>
                    <div><h2 class="text-xl font-bold text-slate-950">Academic period</h2><p class="mt-1 text-sm leading-6 text-slate-500">This period is applied to new requests, assessment forms, subjects, and reporting.</p></div>
                </div>
            </div>

            <form method="post" action="{{ route('admin.settings.update') }}" class="p-6 sm:p-8">
                @csrf
                @method('put')
                <fieldset>
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <legend class="text-sm font-bold text-slate-800">Choose active semester</legend>
                        <span class="text-xs text-slate-400">Previous records remain preserved</span>
                    </div>
                    <div class="mt-3 grid gap-3 md:grid-cols-3">
                        @foreach(\App\Models\Semester::LABELS as $number => $label)
                            <label class="group relative cursor-pointer rounded-2xl border border-slate-200 p-4 transition hover:border-blue-300 hover:bg-blue-50/50 has-[:checked]:border-[#123A63] has-[:checked]:bg-blue-50 has-[:checked]:ring-1 has-[:checked]:ring-[#123A63]">
                                <input type="radio" name="semester" value="{{ $number }}" class="peer sr-only" @checked((int) old('semester', $currentSemester?->number() ?? 1) === $number) required>
                                <span class="flex items-center justify-between gap-3">
                                    <span><span class="block text-xs font-bold uppercase tracking-wider text-slate-400">Semester {{ $number }}</span><span class="mt-1 block font-bold text-slate-800">{{ $label }}</span></span>
                                    <span class="flex size-5 items-center justify-center rounded-full border-2 border-slate-300 bg-white peer-checked:border-[#123A63]"><span class="size-2 rounded-full bg-[#123A63] opacity-0 peer-checked:opacity-100"></span></span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('semester')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <div class="mt-7 max-w-md">
                    <label for="academic_year" class="font-bold text-slate-800">Academic year</label>
                    <div class="mt-2 flex items-center rounded-xl border border-slate-300 bg-white focus-within:border-[#123A63] focus-within:ring-1 focus-within:ring-[#123A63]">
                        <span class="border-r border-slate-200 px-4 py-3 text-sm font-bold text-slate-400">A.Y.</span>
                        <input id="academic_year" name="academic_year" value="{{ old('academic_year', $currentAcademicYear?->name ?? '2026-2027') }}" placeholder="2026-2027" pattern="\d{4}-\d{4}" required class="border-0 focus:ring-0">
                    </div>
                    <p class="mt-2 text-xs leading-5 text-slate-500">Use the format YYYY-YYYY, such as 2026-2027.</p>
                    @error('academic_year')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 pt-6">
                    <p class="max-w-md text-xs leading-5 text-slate-500">Changing the period does not delete historical requests, assessment forms, or assignments.</p>
                    <button class="rounded-xl bg-[#123A63] px-6 py-3 font-bold text-white shadow-sm transition hover:bg-[#245B8E]">Save academic period</button>
                </div>
            </form>
        </section>

        <div class="space-y-6">
            <section class="overflow-hidden rounded-3xl border {{ $maintenanceMode ? 'border-amber-300' : 'border-slate-200' }} bg-white shadow-sm" x-data="{ enabled: @js($maintenanceMode) }">
                <div class="{{ $maintenanceMode ? 'bg-amber-50' : 'bg-slate-50' }} border-b border-inherit px-6 py-5">
                    <div class="flex items-start gap-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl {{ $maintenanceMode ? 'bg-amber-200 text-amber-900' : 'bg-slate-200 text-slate-700' }} text-lg font-black">02</span>
                        <div><h2 class="text-lg font-bold text-slate-950">Maintenance mode</h2><p class="mt-1 text-sm text-slate-500">Control access during system maintenance.</p></div>
                    </div>
                </div>
                <form method="post" action="{{ route('admin.settings.update') }}" class="p-6">
                    @csrf
                    @method('put')
                    <input type="hidden" name="maintenance_mode" value="0">
                    <label class="flex cursor-pointer items-start justify-between gap-5 rounded-2xl border border-slate-200 p-4">
                        <span><strong class="block text-slate-900" x-text="enabled ? 'Maintenance enabled' : 'Portal is available'"></strong><span class="mt-1 block text-sm leading-5 text-slate-500" x-text="enabled ? 'Only administrators will retain access.' : 'Students and staff can access the portal.'"></span></span>
                        <span class="relative mt-1 inline-flex shrink-0">
                            <input type="checkbox" name="maintenance_mode" value="1" class="peer sr-only" x-model="enabled">
                            <span class="h-7 w-12 rounded-full bg-slate-300 transition peer-checked:bg-amber-500"></span>
                            <span class="absolute left-1 top-1 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                        </span>
                    </label>
                    <div x-show="enabled" x-cloak class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm leading-5 text-amber-900">Students and non-admin staff will be signed out or shown the maintenance page.</div>
                    <button class="mt-5 w-full rounded-xl px-5 py-3 font-bold text-white transition" :class="enabled ? 'bg-amber-700 hover:bg-amber-800' : 'bg-[#123A63] hover:bg-[#245B8E]'">Save access setting</button>
                </form>
            </section>

            <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 bg-slate-50 px-6 py-5">
                    <div class="flex items-start gap-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-lg font-black text-emerald-800">03</span>
                        <div><h2 class="text-lg font-bold text-slate-950">Excuse-slip signatory</h2><p class="mt-1 text-sm text-slate-500">Name printed on every official slip.</p></div>
                    </div>
                </div>
                <form method="post" action="{{ route('admin.settings.update') }}" class="p-6">
                    @csrf
                    @method('put')
                    <label for="program_head_name" class="font-bold text-slate-800">Program head name</label>
                    <input id="program_head_name" name="program_head_name" value="{{ old('program_head_name', $programHeadName) }}" maxlength="255" required class="mt-2">
                    @error('program_head_name')<p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                    <div class="mt-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center">
                        <p class="text-[10px] font-bold uppercase tracking-[.18em] text-slate-400">Issued and verified by</p>
                        <p class="mt-3 border-b border-slate-400 pb-1 font-serif font-bold text-slate-800">{{ old('program_head_name', $programHeadName) }}</p>
                        <p class="mt-1 text-xs text-slate-500">Program Head</p>
                    </div>
                    <button class="mt-5 w-full rounded-xl bg-[#123A63] px-5 py-3 font-bold text-white hover:bg-[#245B8E]">Save signatory</button>
                </form>
            </section>
        </div>
    </div>
</div>
@endsection
