<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lecturers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nidn', 30)->nullable()->unique();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('name')->index();
            $table->string('email')->nullable()->index();
            $table->string('phone', 30)->nullable();
            $table->foreignId('study_program_id')->constrained('study_programs')->restrictOnDelete();
            $table->string('academic_position', 100)->nullable();
            $table->string('employment_status', 50)->nullable();
            $table->string('photo')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index('study_program_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lecturers');
    }
};
