<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_position_id')->constrained('organization_positions')->cascadeOnDelete();
            $table->foreignId('organization_person_id')->constrained('organization_people')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_position_id', 'status', 'start_date'], 'org_appointments_position_status_start');
            $table->index(['organization_person_id', 'status'], 'org_appointments_person_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_appointments');
    }
};
