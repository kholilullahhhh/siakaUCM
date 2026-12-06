<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_plan_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_plan_card_id')->constrained('study_plan_cards')->cascadeOnDelete();
            $table->string('action', 50);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['study_plan_card_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plan_histories');
    }
};
