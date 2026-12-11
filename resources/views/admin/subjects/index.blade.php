@extends('layouts.app')
@section('title', 'Subjects')
@section('content')
<div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <p class="text-sm font-semibold uppercase tracking-widest text-[#245B8E]">Administration</p>
        <h1 class="mt-1 text-3xl font-bold text-slate-900">Subjects</h1>
        <p class="mt-2 text-slate-500">Manage the subjects available for each course and year level.</p>
    </div>
    <button type="button" onclick="document.getElementById('add-subject-modal').showModal()" class="rounded-xl bg-[#123A63] px-5 py-3 text-center font-semibold text-white hover:bg-[#245B8E]">+ Add Subjects</button>
</div>

@php
    $initialSubjectRows = old('subjects', array_fill(0, 5, ['code' => '', 'name' => '', 'year_level' => '']));
@endphp
<dialog id="add-subject-modal" class="m-auto max-h-[92vh] w-[min(72rem,calc(100%-2rem))] rounded-3xl border border-slate-200 p-0 shadow-2xl backdrop:bg-slate-900/50">
    <form method="post" action="{{ route('admin.subjects.store') }}" class="flex max-h-[92vh] flex-col" x-data="subjectBatchGrid(@js($initialSubjectRows))" @submit.prevent="submit($el)" @pointerup.window="finishFill()" @pointercancel.window="finishFill()">
        @csrf
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 p-6 sm:px-8">
            <div><p class="text-xs font-bold uppercase tracking-widest text-[#15803d]">Subject catalog</p><h2 class="mt-1 text-2xl font-bold text-slate-900">Add subjects in batch</h2><p class="mt-2 text-sm text-slate-500">Enter multiple subjects in the grid or paste rows copied from Excel.</p></div>
            <button type="button" onclick="document.getElementById('add-subject-modal').close()" class="text-2xl leading-none text-slate-400" aria-label="Close">&times;</button>
        </div>
        <div class="overflow-y-auto p-6 sm:px-8">
            <div class="grid gap-5 sm:grid-cols-2">
                <div><label for="modal-course">Course for all rows *</label><select id="modal-course" name="course_id" required><option value="">Select course</option>@foreach($courses as $course)<option value="{{ $course->id }}" @selected(old('course_id') == $course->id)>{{ $course->code }} &mdash; {{ $course->name }}</option>@endforeach</select></div>
                <div><label for="modal-semester">Semester for all rows *</label><select id="modal-semester" name="semester" required>@foreach(\App\Models\Semester::LABELS as $number => $label)<option value="{{ $number }}" @selected((int) old('semester', $semester) === $number)>{{ $label }}</option>@endforeach</select></div>
            </div>

            @if($errors->any())
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
                    <p class="font-semibold">Please correct the highlighted subject information.</p>
                    <p class="mt-1">{{ $errors->first() }}</p>
                </div>
            @endif

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h3 class="font-semibold text-slate-900">Subject rows</h3>
                    <p class="mt-1 text-xs text-slate-500">Paste Excel columns in this order: code, name, year. Drag a cell's green corner downward to copy it.</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="addRows(5)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">+ 5 rows</button>
                    <button type="button" @click="addRows(1)" class="rounded-lg border border-[#123A63] px-3 py-2 text-sm font-semibold text-[#123A63] hover:bg-blue-50">+ Add row</button>
                </div>
            </div>

            <div class="mt-3 overflow-x-auto rounded-xl border border-slate-300">
                <table class="w-full min-w-[720px] table-fixed text-sm">
                    <thead class="bg-slate-100 text-left text-xs uppercase tracking-wide text-slate-600">
                        <tr><th class="w-12 px-3 py-3 text-center">#</th><th class="w-52 px-3 py-3">Subject code *</th><th class="px-3 py-3">Subject name *</th><th class="w-48 px-3 py-3">Year level *</th><th class="w-16 px-3 py-3"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        <template x-for="(row, index) in rows" :key="row.key">
                            <tr class="group">
                                <td class="bg-slate-50 px-3 py-2 text-center font-medium text-slate-500" x-text="index + 1"></td>
                                <td class="relative p-1.5" @pointerenter="extendFill(index, 'code')">
                                    <input type="text" x-model="row.code" :name="`subjects[${index}][code]`" @paste="pasteRows($event, index, 'code')" placeholder="e.g. CS101" class="rounded-lg border-slate-200 uppercase" aria-label="Subject code">
                                    <span @pointerdown.prevent="startFill(index, 'code')" @dblclick.prevent="fillToBottom(index, 'code')" class="absolute bottom-1 right-1 z-10 h-3 w-3 cursor-crosshair rounded-sm border border-white bg-emerald-600 shadow" title="Drag down to copy; double-click to fill all rows"></span>
                                </td>
                                <td class="relative p-1.5" @pointerenter="extendFill(index, 'name')">
                                    <input type="text" x-model="row.name" :name="`subjects[${index}][name]`" @paste="pasteRows($event, index, 'name')" placeholder="e.g. Programming Fundamentals" class="rounded-lg border-slate-200" aria-label="Subject name">
                                    <span @pointerdown.prevent="startFill(index, 'name')" @dblclick.prevent="fillToBottom(index, 'name')" class="absolute bottom-1 right-1 z-10 h-3 w-3 cursor-crosshair rounded-sm border border-white bg-emerald-600 shadow" title="Drag down to copy; double-click to fill all rows"></span>
                                </td>
                                <td class="relative p-1.5" @pointerenter="extendFill(index, 'year_level')">
                                    <select x-model="row.year_level" :name="`subjects[${index}][year_level]`" @paste="pasteRows($event, index, 'year_level')" class="rounded-lg border-slate-200" aria-label="Year level"><option value="">Select year</option>@foreach(range(1, 5) as $year)<option value="{{ $year }}">Year {{ $year }}</option>@endforeach</select>
                                    <span @pointerdown.prevent="startFill(index, 'year_level')" @dblclick.prevent="fillToBottom(index, 'year_level')" class="absolute bottom-1 right-1 z-10 h-3 w-3 cursor-crosshair rounded-sm border border-white bg-emerald-600 shadow" title="Drag down to copy; double-click to fill all rows"></span>
                                </td>
                                <td class="p-1.5 text-center"><button type="button" @click="removeRow(index)" class="rounded-lg px-3 py-2 text-xl leading-none text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove row">&times;</button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <p x-show="pasteMessage" x-text="pasteMessage" class="mt-3 text-sm font-medium text-emerald-700"></p>
            <p x-show="clientError" x-text="clientError" class="mt-3 text-sm font-medium text-red-600"></p>
        </div>
        <div class="flex items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:px-8">
            <p class="text-sm text-slate-500"><span class="font-bold text-slate-800" x-text="filledCount"></span> subject<span x-show="filledCount !== 1">s</span> ready</p>
            <div class="flex gap-3"><button type="button" onclick="document.getElementById('add-subject-modal').close()" class="rounded-xl border bg-white px-5 py-3 font-semibold">Cancel</button><button class="rounded-xl bg-[#123A63] px-6 py-3 font-semibold text-white hover:bg-[#245B8E]">Add Subjects</button></div>
        </div>
    </form>
</dialog>
<script>
function subjectBatchGrid(initialRows) {
    let nextKey = 0;
    const makeRow = (row = {}) => ({ key: nextKey++, code: row.code ?? '', name: row.name ?? '', year_level: String(row.year_level ?? '') });

    return {
        rows: (initialRows.length ? initialRows : [{}]).map(makeRow),
        clientError: '',
        pasteMessage: '',
        fill: null,
        get filledCount() {
            return this.rows.filter(row => row.code.trim() || row.name.trim() || row.year_level).length;
        },
        addRows(count) {
            for (let index = 0; index < count; index++) this.rows.push(makeRow());
        },
        removeRow(index) {
            this.rows.splice(index, 1);
            if (!this.rows.length) this.rows.push(makeRow());
        },
        startFill(index, field) {
            this.fill = {
                source: index,
                field,
                value: this.rows[index][field],
                originalValues: this.rows.map(row => row[field]),
            };
            document.body.classList.add('select-none');
        },
        extendFill(index, field) {
            if (!this.fill || this.fill.field !== field || index <= this.fill.source) return;

            this.rows.forEach((row, rowIndex) => row[field] = this.fill.originalValues[rowIndex] ?? '');
            for (let rowIndex = this.fill.source + 1; rowIndex <= index; rowIndex++) {
                this.rows[rowIndex][field] = this.fill.value;
            }
        },
        finishFill() {
            this.fill = null;
            document.body.classList.remove('select-none');
        },
        fillToBottom(index, field) {
            const value = this.rows[index][field];
            for (let rowIndex = index + 1; rowIndex < this.rows.length; rowIndex++) {
                this.rows[rowIndex][field] = value;
            }
        },
        clipboardMatrix(clipboard) {
            const html = clipboard?.getData('text/html') ?? '';
            if (html) {
                const documentFragment = new DOMParser().parseFromString(html, 'text/html');
                const tableRows = [...documentFragment.querySelectorAll('table tr')].map(tableRow =>
                    [...tableRow.querySelectorAll(':scope > td, :scope > th')].map(cell => cell.textContent.replace(/\u00a0/g, ' ').trim())
                ).filter(row => row.some(cell => cell !== ''));
                if (tableRows.length) return tableRows;
            }

            const text = clipboard?.getData('text/plain') ?? clipboard?.getData('text') ?? '';
            return text.replace(/\r/g, '').split('\n').filter(line => line.trim() !== '').map(line =>
                line.split('\t').map(cell => cell.trim())
            );
        },
        pasteRows(event, startIndex, startField) {
            let matrix = this.clipboardMatrix(event.clipboardData);
            const columnOrder = ['code', 'name', 'year_level'];
            const startColumn = columnOrder.indexOf(startField);
            const availableColumns = columnOrder.length - startColumn;

            if (!matrix.length || (matrix.length === 1 && matrix[0].length === 1)) return;

            const firstRow = matrix[0].map(value => value.toLowerCase());
            const looksLikeHeader = firstRow.some(value => /subject\s*code|course\s*code|descriptive\s*title|subject\s*name|year\s*level/.test(value));
            if (looksLikeHeader) matrix = matrix.slice(1);
            if (!matrix.length) return;

            event.preventDefault();
            while (this.rows.length < startIndex + matrix.length) this.rows.push(makeRow());

            matrix.forEach((cells, rowOffset) => {
                cells.slice(0, availableColumns).forEach((value, columnOffset) => {
                    const field = columnOrder[startColumn + columnOffset];
                    this.rows[startIndex + rowOffset][field] = field === 'year_level'
                        ? value.replace(/\D/g, '').slice(0, 1)
                        : value.trim();
                });
            });

            const pastedColumnCount = Math.min(Math.max(...matrix.map(row => row.length)), availableColumns);
            this.pasteMessage = `Pasted ${matrix.length} row${matrix.length === 1 ? '' : 's'} into ${pastedColumnCount} column${pastedColumnCount === 1 ? '' : 's'}.`;
            this.clientError = '';
        },
        submit(form) {
            const entered = this.rows.filter(row => row.code.trim() || row.name.trim() || row.year_level);
            if (!entered.length) {
                this.clientError = 'Enter at least one subject before saving.';
                return;
            }
            this.clientError = '';
            this.rows = entered;
            this.$nextTick(() => form.submit());
        },
    };
}
</script>
@if($errors->any())<script>document.getElementById('add-subject-modal').showModal()</script>@endif

<nav class="mt-7 grid grid-cols-2 gap-1 border-b border-slate-300 sm:flex sm:gap-2" aria-label="Subject semesters">
    @foreach(\App\Models\Semester::LABELS as $semesterNumber => $semesterLabel)
        <a href="{{ route('admin.subjects.index', array_merge(request()->except(['page', 'semester']), ['semester' => $semesterNumber])) }}" class="-mb-px rounded-t-xl border px-3 py-3 text-center text-sm font-semibold sm:px-5 sm:text-base {{ $semester === $semesterNumber ? 'border-slate-300 border-b-white bg-white text-[#123A63]' : 'border-transparent text-slate-500 hover:text-[#123A63]' }}">{{ $semesterLabel }} @if($semesterNumber === \App\Models\Semester::currentNumber())<span class="text-xs">(Current)</span>@endif</a>
    @endforeach
</nav>

<form method="get" class="mt-7 grid gap-3 rounded-2xl border bg-white p-4 shadow-sm sm:grid-cols-[1fr_220px_auto]">
    <input type="hidden" name="semester" value="{{ $semester }}">
    <div>
        <label class="sr-only" for="search">Search subjects</label>
        <input id="search" name="search" value="{{ request('search') }}" placeholder="Search by code, subject, or course">
    </div>
    <div>
        <label class="sr-only" for="year_level">Year level</label>
        <select id="year_level" name="year_level">
            <option value="">All year levels</option>
            @foreach(range(1, 5) as $year)<option value="{{ $year }}" @selected(request('year_level') == $year)>Year {{ $year }}</option>@endforeach
        </select>
    </div>
    <button class="rounded-xl bg-[#123A63] px-6 py-3 font-semibold text-white hover:bg-[#245B8E]">Search</button>
</form>

<div class="mt-7 space-y-3 md:hidden">
    @forelse($subjects as $subject)
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-bold text-[#123A63]">{{ $subject->code }}</p>
                    <h2 class="mt-1 font-semibold leading-snug text-slate-900">{{ $subject->name }}</h2>
                </div>
                <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ $subject->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $subject->is_active ? 'Active' : 'Inactive' }}</span>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-4 border-y border-slate-100 py-4 text-sm">
                <div class="col-span-2">
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Course</dt>
                    <dd class="mt-1 text-slate-700"><b>{{ $subject->course->code }}</b> <span class="text-slate-500">&mdash; {{ $subject->course->name }}</span></dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Year level</dt>
                    <dd class="mt-1 font-medium text-slate-700">Year {{ $subject->year_level }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Semester</dt>
                    <dd class="mt-1 font-medium text-slate-700">{{ \App\Models\Semester::LABELS[$subject->semester] ?? 'Unknown' }}</dd>
                </div>
            </dl>

            <a href="{{ route('admin.subjects.edit', $subject) }}" class="mt-4 block w-full rounded-xl border border-[#123A63] px-4 py-2.5 text-center text-sm font-semibold text-[#123A63] hover:bg-blue-50">Edit Subject</a>
        </article>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center text-slate-500 shadow-sm">No subjects have been added for this semester yet.</div>
    @endforelse
</div>

<div class="mt-7 hidden overflow-hidden rounded-2xl border bg-white shadow-sm md:block">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr><th class="px-5 py-4">Code</th><th class="px-5 py-4">Subject</th><th class="px-5 py-4">Course</th><th class="px-5 py-4">Year Level</th><th class="px-5 py-4">Semester</th><th class="px-5 py-4">Status</th><th class="px-5 py-4 text-right">Actions</th></tr>
            </thead>
            <tbody class="divide-y">
                @forelse($subjects as $subject)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-4 font-semibold text-[#123A63]">{{ $subject->code }}</td>
                        <td class="px-5 py-4 font-medium text-slate-900">{{ $subject->name }}</td>
                        <td class="px-5 py-4">{{ $subject->course->code }} <span class="text-slate-500">— {{ $subject->course->name }}</span></td>
                        <td class="px-5 py-4">Year {{ $subject->year_level }}</td>
                        <td class="px-5 py-4">{{ \App\Models\Semester::LABELS[$subject->semester] ?? 'Unknown' }}</td>
                        <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $subject->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $subject->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td class="px-5 py-4 text-right"><a href="{{ route('admin.subjects.edit', $subject) }}" class="rounded-lg border border-[#123A63] px-3 py-2 font-semibold text-[#123A63] hover:bg-blue-50">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-14 text-center text-slate-400">No subjects have been added for this semester yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $subjects->links() }}</div>
@endsection
