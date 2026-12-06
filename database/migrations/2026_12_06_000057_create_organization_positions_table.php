<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_period_id')->constrained('organization_periods')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('organization_positions')->cascadeOnDelete();
            $table->string('position_name');
            $table->string('position_code', 80)->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('level')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true)->index();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();

            $table->index(['organization_period_id', 'parent_id', 'sort_order'], 'org_positions_period_parent_sort');
            $table->index(['organization_period_id', 'level'], 'org_positions_period_level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_positions');
    }
};
