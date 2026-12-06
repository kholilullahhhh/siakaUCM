<?php

namespace App\Repositories;

use App\Contracts\Repositories\StudentRegistrationRepository as StudentRegistrationRepositoryContract;
use App\Models\StudentRegistration;
use App\Support\AcademicScope;

class StudentRegistrationRepository extends BaseRepository implements StudentRegistrationRepositoryContract
{
    public function __construct(StudentRegistration $model)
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

    public function allForScope(AcademicScope $scope, array $filters = [])
    {
        $query = $this->model->newQuery()
            ->with(['student.studyProgram', 'semester.academicYear'])
            ->orderByDesc('semester_id')
            ->orderBy('student_id');

        if (! $scope->all) {
            if ($scope->studentId !== null) {
                $query->where('student_id', $scope->studentId);
            } elseif ($scope->lecturerId !== null) {
                $query->whereHas('student.advisors', fn ($advisor) => $advisor->where('lecturers.id', $scope->lecturerId));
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

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('student', function ($student) use ($search) {
                $student->where('nim', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%");
            });
        }

        return $query->get();
    }
}
