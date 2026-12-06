<?php

namespace App\Repositories;

use App\Contracts\Repositories\ClassOfferingRepository as ClassOfferingRepositoryContract;
use App\Models\ClassOffering;
use App\Support\AcademicScope;

class ClassOfferingRepository extends BaseRepository implements ClassOfferingRepositoryContract
{
    public function __construct(ClassOffering $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['semester', 'course', 'studyProgram', 'curriculum', 'classType', 'room'])
            ->withCount(['participants as active_participants_count' => fn ($query) => $query->where('status', 'active')])
            ->orderByDesc('semester_id')
            ->orderBy('class_code')
            ->get();
    }

    public function findForUpdate(int $id)
    {
        return $this->model->newQuery()
            ->with(['course', 'semester', 'curriculum', 'schedules'])
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        $query = $this->model->newQuery()
            ->with(['semester', 'course', 'studyProgram', 'curriculum', 'classType', 'room'])
            ->withCount(['participants as active_participants_count' => fn ($query) => $query->where('status', 'active')])
            ->orderByDesc('semester_id')
            ->orderBy('class_code');

        if (! $scope->all) {
            if ($scope->lecturerId !== null) {
                $query->where(function ($builder) use ($scope) {
                    if ($scope->studyProgramId !== null) {
                        $builder->where('study_program_id', $scope->studyProgramId);
                    }

                    $builder->orWhereHas(
                        'teachingAssignments',
                        fn ($assignment) => $assignment->where('lecturer_id', $scope->lecturerId)->where('is_active', true)
                    );
                });
            } elseif ($scope->studyProgramId !== null) {
                $query->where('study_program_id', $scope->studyProgramId);
            } elseif ($scope->facultyId !== null) {
                $query->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
            } else {
                return collect();
            }
        }

        if (! empty($filters['semester_id'])) {
            $query->where('semester_id', $filters['semester_id']);
        }

        if (! empty($filters['study_program_id'])) {
            $query->where('study_program_id', $filters['study_program_id']);
        }

        if (! empty($filters['course_id'])) {
            $query->where('course_id', $filters['course_id']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return $query->get();
    }
}
