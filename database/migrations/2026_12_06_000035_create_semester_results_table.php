<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semester_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->unsignedSmallInteger('total_sks')->default(0);
            $table->decimal('ips', 3, 2)->default(0);
            $table->decimal('ipk', 3, 2)->default(0);
            $table->dateTime('computed_at');
            $table->boolean('is_published')->default(false)->index();
            $table->timestamps();

            $table->unique(['student_id', 'semester_id']);
            $table->index('semester_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semester_results');
    }
};
