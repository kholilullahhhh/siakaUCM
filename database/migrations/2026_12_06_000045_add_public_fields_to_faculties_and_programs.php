<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->string('slug', 160)->nullable()->after('name');
            $table->string('image_path')->nullable()->after('description');
            $table->string('website')->nullable()->after('image_path');
            $table->unique('slug');
        });

        Schema::table('study_programs', function (Blueprint $table) {
            $table->string('slug', 160)->nullable()->after('name');
            $table->string('image_path')->nullable()->after('description');
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('faculties', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'image_path', 'website']);
        });

        Schema::table('study_programs', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'image_path']);
        });
    }
};
