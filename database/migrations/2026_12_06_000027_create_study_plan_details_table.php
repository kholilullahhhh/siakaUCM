<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_plan_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_plan_card_id')->constrained('study_plan_cards')->cascadeOnDelete();
            $table->foreignId('class_offering_id')->constrained('class_offerings')->restrictOnDelete();
            $table->unsignedTinyInteger('sks_snapshot');
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();

            $table->unique(['study_plan_card_id', 'class_offering_id']);
            $table->index('class_offering_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plan_details');
    }
};
