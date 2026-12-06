<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_bill_id')->constrained('student_bills')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->dateTime('paid_at');
            $table->string('method', 50)->nullable();
            $table->string('reference_no', 100)->nullable()->unique();
            $table->string('proof_path')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('student_bill_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_records');
    }
};
