<?php

namespace App\Repositories;

use App\Contracts\Repositories\CourseGradeRepository as CourseGradeRepositoryContract;
use App\Models\CourseGrade;
use App\Support\AcademicScope;

class CourseGradeRepository extends BaseRepository implements CourseGradeRepositoryContract
{
    public function __construct(CourseGrade $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['student.studyProgram', 'classOffering.course', 'semester'])
            ->orderByDesc('semester_id')
            ->orderBy('student_id')
            ->get();
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        $query = $this->model->newQuery()
            ->with(['student.studyProgram', 'classOffering.course', 'semester'])
            ->orderByDesc('semester_id')
            ->orderBy('student_id');

        if (! $scope->all) {
            if ($scope->studentId !== null) {
                $query->where('student_id', $scope->studentId)->where('status', 'published');
            } elseif ($scope->lecturerId !== null) {
                $query->whereHas('classOffering.teachingAssignments', function ($assignment) use ($scope) {
                    $assignment->where('lecturer_id', $scope->lecturerId)->where('is_active', true);
                });
            } elseif ($scope->studyProgramId !== null) {
                $query->whereHas('classOffering', fn ($offering) => $offering->where('study_program_id', $scope->studyProgramId));
            } elseif ($scope->facultyId !== null) {
                $query->whereHas('classOffering.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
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

        return $query->get();
    }
}
