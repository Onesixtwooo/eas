<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL may use the old composite unique index to support the
        // student_id foreign key. Give that foreign key its own index before
        // replacing the unique constraint with its period-aware equivalent.
        Schema::table('student_subject', function (Blueprint $table) {
            $table->index('student_id', 'student_subject_student_id_foreign_index');
        });

        Schema::table('student_subject', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'subject_id']);
            $table->foreignId('academic_year_id')->nullable()->after('subject_id')->constrained();
            $table->foreignId('semester_id')->nullable()->after('academic_year_id')->constrained();
            $table->unique(
                ['student_id', 'subject_id', 'academic_year_id', 'semester_id'],
                'student_subject_period_unique'
            );
        });

        $academicYearId = DB::table('academic_years')->where('is_current', true)->value('id');
        $semesterId = DB::table('semesters')->where('is_current', true)->value('id');
        if ($academicYearId && $semesterId) {
            DB::table('student_subject')->whereNull('academic_year_id')->whereNull('semester_id')->update([
                'academic_year_id' => $academicYearId,
                'semester_id' => $semesterId,
            ]);
        }

        $this->normalizeCurrentRows('academic_years');
        $this->normalizeCurrentRows('semesters');

        Schema::table('academic_years', function (Blueprint $table) {
            $table->unsignedTinyInteger('current_key')
                ->virtualAs('case when is_current = 1 then 1 else null end')
                ->unique();
        });
        Schema::table('semesters', function (Blueprint $table) {
            $table->unsignedTinyInteger('current_key')
                ->virtualAs('case when is_current = 1 then 1 else null end')
                ->unique();
        });
    }

    public function down(): void
    {
        Schema::table('student_subject', function (Blueprint $table) {
            $table->dropUnique('student_subject_period_unique');
            $table->dropConstrainedForeignId('semester_id');
            $table->dropConstrainedForeignId('academic_year_id');
            $table->unique(['student_id', 'subject_id']);
        });
        Schema::table('student_subject', function (Blueprint $table) {
            $table->dropIndex('student_subject_student_id_foreign_index');
        });
        Schema::table('academic_years', function (Blueprint $table) {
            $table->dropUnique(['current_key']);
            $table->dropColumn('current_key');
        });
        Schema::table('semesters', function (Blueprint $table) {
            $table->dropUnique(['current_key']);
            $table->dropColumn('current_key');
        });
    }

    private function normalizeCurrentRows(string $table): void
    {
        $currentIds = DB::table($table)->where('is_current', true)->orderBy('id')->pluck('id');
        if ($currentIds->isEmpty()) {
            return;
        }

        DB::table($table)->whereIn('id', $currentIds->skip(1))->update(['is_current' => false]);
    }
};
