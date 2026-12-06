<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_plan_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('academic_advisor_id')->nullable()->constrained('lecturers')->nullOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedSmallInteger('total_sks')->default(0);
            $table->dateTime('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'semester_id']);
            $table->index(['semester_id', 'status']);
            $table->index('academic_advisor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plan_cards');
    }
};
