<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faculty', function (Blueprint $table) {
            $table->json('archive_metadata')->nullable()->after('archived_at');
        });
    }

    public function down(): void
    {
        Schema::table('faculty', fn (Blueprint $table) => $table->dropColumn('archive_metadata'));
    }
};
