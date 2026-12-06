<?php

namespace App\Services;

use App\Models\StudentBill;
use Illuminate\Validation\ValidationException;

class FinanceEligibilityService
{
    public function assertNoOutstandingBills(int $studentId, int $semesterId): void
    {
        if ((string) get_setting('academic.registration_requires_payment', '0') !== '1') {
            return;
        }

        $hasOutstanding = StudentBill::query()
            ->where('student_id', $studentId)
            ->where('semester_id', $semesterId)
            ->whereIn('status', ['unpaid', 'partial'])
            ->exists();

        if ($hasOutstanding) {
            throw ValidationException::withMessages([
                'student_id' => 'Masih terdapat tagihan semester yang belum lunas.',
            ]);
        }
    }
}
