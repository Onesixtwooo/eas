<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ExcuseRequest;
use App\Models\Section;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $academicYears = AcademicYear::orderByDesc('is_current')->orderByDesc('name')->get();
        $semesters = Semester::orderByDesc('is_current')->orderBy('id')->get();
        $academicYearId = $this->selectedId($request->integer('academic_year_id'), $academicYears, 'is_current');
        $semesterId = $this->selectedId($request->integer('semester_id'), $semesters, 'is_current');
        $yearLevel = in_array($request->integer('year_level'), range(1, 5), true) ? $request->integer('year_level') : null;
        $sectionId = $request->integer('section_id') ?: null;
        $riskThreshold = max(2, min(20, $request->integer('risk_threshold', 3)));

        $sections = Section::with('course')->where('is_active', true)
            ->when($yearLevel, fn ($query) => $query->where('year_level', $yearLevel))
            ->orderBy('year_level')->orderBy('course_id')->orderBy('name')->get();

        $requests = ExcuseRequest::query()
            ->with(['student.user', 'student.course', 'student.section', 'subject', 'subjects', 'facilitator.user', 'facilitators.user', 'reasonCategory'])
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->when($academicYearId, fn ($query) => $query->where('academic_year_id', $academicYearId))
            ->when($semesterId, fn ($query) => $query->where('semester_id', $semesterId))
            ->when($yearLevel, fn ($query) => $query->where(function ($scope) use ($yearLevel) {
                $scope->where('reported_year_level', $yearLevel)
                    ->orWhere(fn ($fallback) => $fallback->whereNull('reported_year_level')
                        ->whereHas('student', fn ($student) => $student->where('year_level', $yearLevel)));
            }))
            ->when($sectionId, fn ($query) => $query->where(function ($scope) use ($sectionId) {
                $scope->where('reported_section_id', $sectionId)
                    ->orWhere(fn ($fallback) => $fallback->whereNull('reported_section_id')
                        ->whereHas('student', fn ($student) => $student->where('section_id', $sectionId)));
            }))
            ->get();

        $riskRequests = $requests->where('status', '!=', 'rejected');
        $incidents = $riskRequests->unique(fn ($item) => $item->student_id.'|'.$item->absence_date->toDateString().'|'.$item->attendance_type);
        $studentRisk = $incidents->groupBy('student_id')->map(function (Collection $studentIncidents) use ($riskThreshold) {
            $sample = $studentIncidents->first();
            $absences = $studentIncidents->where('attendance_type', 'absent')->count();
            $late = $studentIncidents->where('attendance_type', 'late')->count();
            $total = $absences + $late;

            return [
                'student' => $sample->student,
                'absences' => $absences,
                'late' => $late,
                'total' => $total,
                'is_at_risk' => $total >= $riskThreshold,
                'last_incident' => $studentIncidents->max('absence_date'),
            ];
        })->sortByDesc('total')->values();

        $atRiskStudents = $studentRisk->where('is_at_risk')->values();
        $yearBreakdown = $this->incidentBreakdown($incidents, fn ($item) => 'Year '.($item->reported_year_level ?: $item->student?->year_level ?: 'Unknown'));
        $blockBreakdown = $this->incidentBreakdown($incidents, function ($item) {
            $course = $item->reported_course_code ?: $item->student?->course?->code ?: 'Course';
            $year = $item->reported_year_level ?: $item->student?->year_level ?: '?';
            $block = $item->reported_section_name ?: $item->student?->section?->name ?: 'No block';
            return "{$course} {$year}-{$block}";
        });

        $subjectStats = $this->subjectStats($requests);
        $instructorStats = $this->instructorStats($requests);
        $reasonStats = $this->reasonStats($requests);
        $reasonMonthly = $this->reasonMonthly($requests, $reasonStats->take(5)->pluck('name'));

        return view('admin.analytics.index', compact(
            'academicYears', 'semesters', 'academicYearId', 'semesterId', 'yearLevel', 'sectionId', 'sections',
            'riskThreshold', 'studentRisk', 'atRiskStudents', 'yearBreakdown', 'blockBreakdown',
            'subjectStats', 'instructorStats', 'reasonStats', 'reasonMonthly', 'requests', 'incidents'
        ));
    }

    private function selectedId(int $requestedId, Collection $options, string $currentColumn): ?int
    {
        if ($requestedId && $options->contains('id', $requestedId)) {
            return $requestedId;
        }

        return $options->firstWhere($currentColumn, true)?->id ?? $options->first()?->id;
    }

    private function incidentBreakdown(Collection $incidents, callable $label): Collection
    {
        return $incidents->groupBy($label)->map(function (Collection $items, string $name) {
            return [
                'name' => $name,
                'absences' => $items->where('attendance_type', 'absent')->count(),
                'late' => $items->where('attendance_type', 'late')->count(),
                'students' => $items->pluck('student_id')->unique()->count(),
                'total' => $items->count(),
            ];
        })->sortByDesc('total')->values();
    }

    private function subjectStats(Collection $requests): Collection
    {
        $rows = collect();
        foreach ($requests as $item) {
            $subjects = $item->subjects->isNotEmpty() ? $item->subjects : collect([$item->subject])->filter();
            foreach ($subjects->unique('id') as $subject) {
                $rows->push(['subject' => $subject, 'request' => $item]);
            }
        }

        return $rows->groupBy(fn ($row) => $row['subject']->id)->map(function (Collection $items) {
            $requests = $items->pluck('request');
            $subject = $items->first()['subject'];
            return [
                'subject' => $subject,
                'requests' => $requests->count(),
                'students' => $requests->pluck('student_id')->unique()->count(),
                'approved' => $requests->whereIn('status', ['approved', 'acknowledged', 'completed'])->count(),
                'completed' => $requests->where('status', 'completed')->count(),
            ];
        })->sortByDesc('requests')->values();
    }

    private function instructorStats(Collection $requests): Collection
    {
        $rows = collect();
        foreach ($requests as $item) {
            $instructors = $item->facilitators->isNotEmpty() ? $item->facilitators : collect([$item->facilitator])->filter();
            foreach ($instructors->unique('id') as $faculty) {
                $rows->push(['faculty' => $faculty, 'request' => $item]);
            }
        }

        return $rows->groupBy(fn ($row) => $row['faculty']->id)->map(function (Collection $items) {
            $requests = $items->pluck('request');
            $confirmed = $requests->whereIn('status', ['approved', 'acknowledged', 'completed']);
            $acknowledged = $confirmed->whereIn('status', ['acknowledged', 'completed'])->count();
            $completed = $confirmed->where('status', 'completed')->count();
            $handlingMinutes = $confirmed->filter(fn ($item) => $item->approved_at && $item->completed_at)
                ->map(fn ($item) => $item->approved_at->diffInMinutes($item->completed_at));

            return [
                'faculty' => $items->first()['faculty'],
                'requests' => $requests->count(),
                'confirmed' => $confirmed->count(),
                'acknowledgement_rate' => $confirmed->count() ? round(($acknowledged / $confirmed->count()) * 100) : 0,
                'completion_rate' => $confirmed->count() ? round(($completed / $confirmed->count()) * 100) : 0,
                'average_minutes' => $handlingMinutes->isNotEmpty() ? (int) round($handlingMinutes->average()) : null,
            ];
        })->sortByDesc('requests')->values();
    }

    private function reasonStats(Collection $requests): Collection
    {
        return $requests->groupBy('reason_category_id')->map(function (Collection $items) {
            $decided = $items->whereIn('status', ['approved', 'acknowledged', 'completed', 'rejected']);
            $approved = $decided->whereIn('status', ['approved', 'acknowledged', 'completed'])->count();
            $rejected = $decided->where('status', 'rejected')->count();

            return [
                'name' => $items->first()->reasonCategory?->name ?? 'Uncategorized',
                'requests' => $items->count(),
                'students' => $items->pluck('student_id')->unique()->count(),
                'approval_rate' => $decided->count() ? round(($approved / $decided->count()) * 100) : null,
                'rejection_rate' => $decided->count() ? round(($rejected / $decided->count()) * 100) : null,
            ];
        })->sortByDesc('requests')->values();
    }

    private function reasonMonthly(Collection $requests, Collection $topReasons): Collection
    {
        $end = ($requests->max('absence_date') ?? now())->copy()->startOfMonth();

        return collect(range(5, 0))->map(function (int $monthsAgo) use ($requests, $topReasons, $end) {
            $month = $end->copy()->subMonths($monthsAgo);
            $monthlyRequests = $requests->filter(fn ($item) => $item->absence_date->format('Y-m') === $month->format('Y-m'));

            return [
                'label' => $month->format('M Y'),
                'total' => $monthlyRequests->count(),
                'reasons' => $topReasons->mapWithKeys(fn ($reason) => [$reason => $monthlyRequests->where('reasonCategory.name', $reason)->count()]),
            ];
        });
    }
}
