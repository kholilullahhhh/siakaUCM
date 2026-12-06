<?php

namespace App\Repositories;

use App\Contracts\Repositories\StudentBillRepository as StudentBillRepositoryContract;
use App\Models\StudentBill;
use App\Support\AcademicScope;

class StudentBillRepository extends BaseRepository implements StudentBillRepositoryContract
{
    public function __construct(StudentBill $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['student.studyProgram', 'semester', 'billingType'])
            ->withSum(['payments as verified_amount' => fn ($query) => $query->where('status', 'verified')], 'amount')
            ->orderByDesc('semester_id')
            ->orderBy('student_id')
            ->get();
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        $query = $this->model->newQuery()
            ->with(['student.studyProgram', 'semester', 'billingType'])
            ->withSum(['payments as verified_amount' => fn ($query) => $query->where('status', 'verified')], 'amount')
            ->orderByDesc('semester_id')
            ->orderBy('student_id');

        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            // Finance-wide scope.
        } elseif ($scope->studentId !== null) {
            $query->where('student_id', $scope->studentId);
        } elseif ($scope->studyProgramId !== null) {
            $query->whereHas('student', fn ($student) => $student->where('study_program_id', $scope->studyProgramId));
        } elseif ($scope->facultyId !== null) {
            $query->whereHas('student.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
        } else {
            return collect();
        }

        if (! empty($filters['semester_id'])) {
            $query->where('semester_id', $filters['semester_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['billing_type_id'])) {
            $query->where('billing_type_id', $filters['billing_type_id']);
        }

        if (! empty($filters['study_program_id'])) {
            $query->whereHas('student', fn ($student) => $student->where('study_program_id', $filters['study_program_id']));
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('student', function ($student) use ($search) {
                $student->where('nim', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%");
            });
        }

        return $query->get();
    }
}
