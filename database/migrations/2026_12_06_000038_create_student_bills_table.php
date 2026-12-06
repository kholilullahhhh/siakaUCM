<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('billing_type_id')->constrained('billing_types')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('unpaid')->index();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'semester_id', 'billing_type_id']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_bills');
    }
};
