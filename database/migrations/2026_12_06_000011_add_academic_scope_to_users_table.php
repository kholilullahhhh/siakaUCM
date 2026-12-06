<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('faculty_id')->nullable()->after('role_id')->index();
            $table->unsignedBigInteger('study_program_id')->nullable()->after('faculty_id')->index();
        });

        // SQLite cannot add foreign keys to an existing table. Fresh installs still
        // get the indexes; MySQL/PostgreSQL get the referential constraints.
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->foreign('faculty_id')->references('id')->on('faculties')->nullOnDelete();
                $table->foreign('study_program_id')->references('id')->on('study_programs')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['faculty_id']);
                $table->dropForeign(['study_program_id']);
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['faculty_id', 'study_program_id']);
        });
    }
};
