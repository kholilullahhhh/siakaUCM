<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_grades', function (Blueprint $table) {
            $table->index(['status', 'semester_id'], 'course_grades_status_semester_index');
        });

        Schema::table('student_bills', function (Blueprint $table) {
            $table->index(['semester_id', 'status'], 'student_bills_semester_status_index');
        });

        Schema::table('payment_records', function (Blueprint $table) {
            $table->index(['status', 'paid_at'], 'payments_status_paid_at_index');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->index(['is_active', 'publish_start', 'publish_end'], 'announcements_visible_index');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_notifiable_read_index');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index(['action', 'created_at'], 'activity_logs_action_created_index');
        });

        Schema::table('class_participants', function (Blueprint $table) {
            $table->index(['class_offering_id', 'status'], 'class_participants_offering_status_index');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->index(['attendance_session_id', 'status'], 'attendances_session_status_index');
        });
    }

    public function down(): void
    {
        Schema::table('course_grades', function (Blueprint $table) {
            $table->dropIndex('course_grades_status_semester_index');
        });

        Schema::table('student_bills', function (Blueprint $table) {
            $table->dropIndex('student_bills_semester_status_index');
        });

        Schema::table('payment_records', function (Blueprint $table) {
            $table->dropIndex('payments_status_paid_at_index');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex('announcements_visible_index');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_notifiable_read_index');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('activity_logs_action_created_index');
        });

        Schema::table('class_participants', function (Blueprint $table) {
            $table->dropIndex('class_participants_offering_status_index');
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('attendances_session_status_index');
        });
    }
};
