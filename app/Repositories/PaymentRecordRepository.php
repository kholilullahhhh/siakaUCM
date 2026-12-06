<?php

namespace App\Repositories;

use App\Contracts\Repositories\PaymentRecordRepository as PaymentRecordRepositoryContract;
use App\Models\PaymentRecord;
use App\Support\AcademicScope;

class PaymentRecordRepository extends BaseRepository implements PaymentRecordRepositoryContract
{
    public function __construct(PaymentRecord $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['studentBill.student.studyProgram', 'studentBill.billingType', 'studentBill.semester'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        $query = $this->model->newQuery()
            ->with(['studentBill.student.studyProgram', 'studentBill.billingType', 'studentBill.semester'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id');

        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            // Finance-wide scope.
        } elseif ($scope->studentId !== null) {
            $query->whereHas('studentBill', fn ($bill) => $bill->where('student_id', $scope->studentId));
        } elseif ($scope->studyProgramId !== null) {
            $query->whereHas('studentBill.student', fn ($student) => $student->where('study_program_id', $scope->studyProgramId));
        } elseif ($scope->facultyId !== null) {
            $query->whereHas('studentBill.student.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
        } else {
            return collect();
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['student_bill_id'])) {
            $query->where('student_bill_id', $filters['student_bill_id']);
        }

        return $query->get();
    }
}
