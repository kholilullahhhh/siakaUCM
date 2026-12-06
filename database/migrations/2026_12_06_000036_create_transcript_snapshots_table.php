<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transcript_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->dateTime('generated_at');
            $table->unsignedSmallInteger('total_sks')->default(0);
            $table->decimal('total_grade_points', 8, 2)->default(0);
            $table->decimal('ipk', 3, 2)->default(0);
            $table->string('graduation_status', 50)->nullable();
            $table->json('payload');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'generated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transcript_snapshots');
    }
};
