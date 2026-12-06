<?php

namespace App\Services;

use App\Models\CourseGrade;
use App\Models\SemesterResult;
use App\Repositories\LecturerRepository;
use App\Repositories\PaymentRecordRepository;
use App\Repositories\StudentBillRepository;
use App\Repositories\StudentRepository;
use App\Support\AcademicScope;

class ReportService
{
    public function __construct(
        protected StudentRepository $studentRepository,
        protected LecturerRepository $lecturerRepository,
        protected StudentBillRepository $studentBillRepository,
        protected PaymentRecordRepository $paymentRepository
    ) {}

    public function students(AcademicScope $scope, array $filters = [])
    {
        return $this->studentRepository->allForScope($scope, $filters);
    }

    public function lecturers(AcademicScope $scope, array $filters = [])
    {
        return $this->lecturerRepository->allForScope($scope, $filters);
    }

    public function academic(AcademicScope $scope, array $filters = []): array
    {
        $results = SemesterResult::query()
            ->with(['student.studyProgram', 'semester'])
            ->where('is_published', true)
            ->when(! empty($filters['semester_id']), fn ($query) => $query->where('semester_id', $filters['semester_id']))
            ->when(! $scope->all, function ($query) use ($scope) {
                if ($scope->studyProgramId !== null) {
                    $query->whereHas('student', fn ($student) => $student->where('study_program_id', $scope->studyProgramId));
                } elseif ($scope->facultyId !== null) {
                    $query->whereHas('student.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
                } elseif ($scope->lecturerId !== null) {
                    $query->whereHas('student.advisors', fn ($advisor) => $advisor->where('lecturers.id', $scope->lecturerId));
                } elseif ($scope->studentId !== null) {
                    $query->where('student_id', $scope->studentId);
                }
            })
            ->orderBy('student_id')
            ->get();

        $grades = CourseGrade::query()
            ->where('status', 'published')
            ->when(! empty($filters['semester_id']), fn ($query) => $query->where('semester_id', $filters['semester_id']))
            ->when(! $scope->all, function ($query) use ($scope) {
                if ($scope->studyProgramId !== null) {
                    $query->whereHas('student', fn ($student) => $student->where('study_program_id', $scope->studyProgramId));
                } elseif ($scope->facultyId !== null) {
                    $query->whereHas('student.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
                }
            })
            ->get();

        return [
            'results' => $results,
            'published_grades' => $grades->count(),
            'average_ips' => $results->isEmpty() ? 0 : round((float) $results->avg('ips'), 2),
            'average_ipk' => $results->isEmpty() ? 0 : round((float) $results->avg('ipk'), 2),
        ];
    }

    public function finance(AcademicScope $scope, array $filters = []): array
    {
        $bills = $this->studentBillRepository->allForScope($scope, $filters);
        $payments = $this->paymentRepository->allForScope($scope, [
            'status' => $filters['status'] ?? null,
        ]);

        $verifiedAmount = (float) $payments->where('status', 'verified')->sum('amount');
        $outstanding = (float) $bills
            ->whereIn('status', ['unpaid', 'partial'])
            ->sum(fn ($bill) => (float) $bill->amount - (float) ($bill->verified_amount ?? 0));

        return [
            'bills' => $bills,
            'payments' => $payments,
            'total_bills' => $bills->count(),
            'total_amount' => round((float) $bills->sum('amount'), 2),
            'verified_amount' => round($verifiedAmount, 2),
            'outstanding_amount' => round(max(0, $outstanding), 2),
            'paid_count' => $bills->where('status', 'paid')->count(),
            'unpaid_count' => $bills->whereIn('status', ['unpaid', 'partial'])->count(),
        ];
    }
}
