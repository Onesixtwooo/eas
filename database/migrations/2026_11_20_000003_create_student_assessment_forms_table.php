<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_assessment_forms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained();
            $table->foreignId('semester_id')->constrained();
            $table->string('path');
            $table->string('original_name');
            $table->string('status', 20)->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'academic_year_id', 'semester_id'], 'student_assessment_period_unique');
        });

        $academicYearId = DB::table('academic_years')->where('is_current', true)->value('id');
        $semesterId = DB::table('semesters')->where('is_current', true)->value('id');
        if (! $academicYearId || ! $semesterId) {
            return;
        }

        DB::table('students')->whereNotNull('assessment_form_path')->orderBy('id')->each(function ($student) use ($academicYearId, $semesterId) {
            DB::table('student_assessment_forms')->insert([
                'student_id' => $student->id,
                'academic_year_id' => $academicYearId,
                'semester_id' => $semesterId,
                'path' => $student->assessment_form_path,
                'original_name' => $student->assessment_form_name ?? 'assessment-form',
                'status' => $student->assessment_form_status ?? ($student->assessment_form_approved_at ? 'approved' : 'pending'),
                'approved_at' => $student->assessment_form_approved_at,
                'created_at' => $student->created_at,
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_assessment_forms');
    }
};
