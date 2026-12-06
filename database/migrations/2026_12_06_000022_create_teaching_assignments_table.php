<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_offering_id')->constrained('class_offerings')->cascadeOnDelete();
            $table->foreignId('lecturer_id')->constrained('lecturers')->restrictOnDelete();
            $table->string('role', 20)->default('utama');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['class_offering_id', 'lecturer_id', 'role']);
            $table->index(['lecturer_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_assignments');
    }
};
