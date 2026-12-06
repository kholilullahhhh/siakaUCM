<?php

namespace App\Repositories;

use App\Contracts\Repositories\StudyPlanCardRepository as StudyPlanCardRepositoryContract;
use App\Models\StudyPlanCard;
use App\Support\AcademicScope;

class StudyPlanCardRepository extends BaseRepository implements StudyPlanCardRepositoryContract
{
    public function __construct(StudyPlanCard $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['student.studyProgram', 'semester.academicYear', 'academicAdvisor'])
            ->withCount('activeDetails')
            ->orderByDesc('semester_id')
            ->orderBy('student_id')
            ->get();
    }

    public function findForUpdate(int $id)
    {
        return $this->model->newQuery()
            ->with([
                'student.curriculum',
                'semester',
                'details.classOffering.course',
                'details.classOffering.schedules',
            ])
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        $query = $this->model->newQuery()
            ->with(['student.studyProgram', 'semester.academicYear', 'academicAdvisor'])
            ->withCount('activeDetails')
            ->orderByDesc('semester_id')
            ->orderBy('student_id');

        if (! $scope->all) {
            if ($scope->studentId !== null) {
                $query->where('student_id', $scope->studentId);
            } elseif ($scope->lecturerId !== null) {
                $query->where('academic_advisor_id', $scope->lecturerId);
            } elseif ($scope->studyProgramId !== null) {
                $query->whereHas('student', fn ($student) => $student->where('study_program_id', $scope->studyProgramId));
            } elseif ($scope->facultyId !== null) {
                $query->whereHas('student.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
            } else {
                return collect();
            }
        }

        if (! empty($filters['semester_id'])) {
            $query->where('semester_id', $filters['semester_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['academic_advisor_id'])) {
            $query->where('academic_advisor_id', $filters['academic_advisor_id']);
        }

        return $query->get();
    }
}
