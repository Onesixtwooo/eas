<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('assessment_form_status', 20)->default('pending')->after('assessment_form_approved_at');
        });

        DB::table('students')
            ->whereNotNull('assessment_form_approved_at')
            ->update(['assessment_form_status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('assessment_form_status');
        });
    }
};
