<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class)->withPivot(['academic_year_id', 'semester_id'])->withTimestamps();
    }

    public function assessmentForms()
    {
        return $this->hasMany(StudentAssessmentForm::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function requests()
    {
        return $this->hasMany(ExcuseRequest::class);
    }

    public function dailyAbsenceReports()
    {
        return $this->hasMany(DailyAbsenceReport::class);
    }

    public function subjectsForPeriod(int $academicYearId, int $semesterId)
    {
        return $this->subjects()->where(function ($query) use ($academicYearId, $semesterId) {
            $query->where(function ($period) use ($academicYearId, $semesterId) {
                $period->where('student_subject.academic_year_id', $academicYearId)
                    ->where('student_subject.semester_id', $semesterId);
            })->orWhere(function ($legacy) {
                $legacy->whereNull('student_subject.academic_year_id')
                    ->whereNull('student_subject.semester_id');
            });
        });
    }
}
