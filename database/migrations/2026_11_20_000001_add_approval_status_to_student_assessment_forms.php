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
            $table->timestamp('assessment_form_approved_at')->nullable()->after('assessment_form_name');
        });

        DB::table('students')
            ->whereNotNull('assessment_form_path')
            ->whereIn('user_id', DB::table('users')->select('id')->whereNotNull('registration_verified_at'))
            ->update(['assessment_form_approved_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('assessment_form_approved_at');
        });
    }
};
