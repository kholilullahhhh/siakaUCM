<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_offering_id')->constrained('class_offerings')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 20);
            $table->decimal('weight', 5, 2);
            $table->decimal('max_score', 5, 2)->default(100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['class_offering_id', 'name']);
            $table->index('class_offering_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_components');
    }
};
