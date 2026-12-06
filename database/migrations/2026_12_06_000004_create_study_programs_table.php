<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->constrained('faculties')->restrictOnDelete();
            $table->foreignId('academic_level_id')->constrained('academic_levels')->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('head_name')->nullable();
            $table->string('accreditation', 50)->nullable();
            $table->unsignedSmallInteger('total_sks_required')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_programs');
    }
};
