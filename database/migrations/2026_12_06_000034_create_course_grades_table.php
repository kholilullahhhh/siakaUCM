<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('class_offering_id')->constrained('class_offerings')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->string('course_code_snapshot', 30);
            $table->string('course_name_snapshot');
            $table->unsignedTinyInteger('sks_snapshot');
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('letter_grade', 3)->nullable();
            $table->decimal('grade_point', 3, 2)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->dateTime('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'class_offering_id']);
            $table->index(['student_id', 'semester_id']);
            $table->index('class_offering_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_grades');
    }
};
