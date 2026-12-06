<?php

namespace App\Repositories;

use App\Contracts\Repositories\StudentAcademicHistoryRepository as StudentAcademicHistoryRepositoryContract;
use App\Models\StudentAcademicHistory;
use App\Support\AcademicScope;

class StudentAcademicHistoryRepository extends BaseRepository implements StudentAcademicHistoryRepositoryContract
{
    public function __construct(StudentAcademicHistory $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['student', 'studyProgram', 'academicYear', 'semester'])
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['student', 'studyProgram', 'academicYear', 'semester'])
            ->orderByDesc('effective_date')
            ->orderByDesc('id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studentId !== null) {
            return $query->where('student_id', $scope->studentId)->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query->where('study_program_id', $scope->studyProgramId)->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                ->get();
        }

        if ($scope->lecturerId !== null) {
            return $query
                ->whereHas('student.advisors', fn ($advisor) => $advisor->where('lecturers.id', $scope->lecturerId))
                ->get();
        }

        return collect();
    }
}
