<?php

namespace App\Repositories;

use App\Contracts\Repositories\SemesterResultRepository as SemesterResultRepositoryContract;
use App\Models\SemesterResult;
use App\Support\AcademicScope;

class SemesterResultRepository extends BaseRepository implements SemesterResultRepositoryContract
{
    public function __construct(SemesterResult $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['student.studyProgram', 'semester.academicYear'])
            ->orderByDesc('semester_id')
            ->orderBy('student_id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['student.studyProgram', 'semester.academicYear'])
            ->orderByDesc('semester_id')
            ->orderBy('student_id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studentId !== null) {
            return $query->where('student_id', $scope->studentId)->where('is_published', true)->get();
        }

        if ($scope->lecturerId !== null) {
            return $query
                ->whereHas('student.advisors', fn ($advisor) => $advisor->where('lecturers.id', $scope->lecturerId))
                ->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query
                ->whereHas('student', fn ($student) => $student->where('study_program_id', $scope->studyProgramId))
                ->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->whereHas('student.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                ->get();
        }

        return collect();
    }
}
