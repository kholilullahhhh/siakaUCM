<?php

namespace App\Repositories;

use App\Contracts\Repositories\StudentAcademicAdvisorRepository as StudentAcademicAdvisorRepositoryContract;
use App\Models\StudentAcademicAdvisor;
use App\Support\AcademicScope;

class StudentAcademicAdvisorRepository extends BaseRepository implements StudentAcademicAdvisorRepositoryContract
{
    public function __construct(StudentAcademicAdvisor $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['student.studyProgram', 'lecturer', 'academicYear'])
            ->orderByDesc('academic_year_id')
            ->orderBy('student_id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['student.studyProgram', 'lecturer', 'academicYear'])
            ->orderByDesc('academic_year_id')
            ->orderBy('student_id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studentId !== null) {
            return $query->where('student_id', $scope->studentId)->get();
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

        if ($scope->lecturerId !== null) {
            return $query->where('lecturer_id', $scope->lecturerId)->get();
        }

        return collect();
    }

    public function existsForStudentYear(int $studentId, int $academicYearId, ?int $exceptId = null): bool
    {
        $query = $this->model->newQuery()
            ->where('student_id', $studentId)
            ->where('academic_year_id', $academicYearId);

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        return $query->exists();
    }
}
