<?php

namespace App\Repositories;

use App\Contracts\Repositories\ClassParticipantRepository as ClassParticipantRepositoryContract;
use App\Models\ClassParticipant;
use App\Support\AcademicScope;

class ClassParticipantRepository extends BaseRepository implements ClassParticipantRepositoryContract
{
    public function __construct(ClassParticipant $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['classOffering.course', 'classOffering.semester', 'student.studyProgram'])
            ->orderByDesc('class_offering_id')
            ->orderBy('student_id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['classOffering.course', 'classOffering.semester', 'student.studyProgram'])
            ->orderByDesc('class_offering_id')
            ->orderBy('student_id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studentId !== null) {
            return $query->where('student_id', $scope->studentId)->get();
        }

        if ($scope->lecturerId !== null) {
            return $query
                ->whereHas('classOffering.teachingAssignments', function ($assignment) use ($scope) {
                    $assignment->where('lecturer_id', $scope->lecturerId)->where('is_active', true);
                })
                ->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query
                ->whereHas('classOffering', fn ($offering) => $offering->where('study_program_id', $scope->studyProgramId))
                ->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->whereHas('classOffering.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                ->get();
        }

        return collect();
    }

    public function activeCountForOffering(int $classOfferingId, ?int $exceptStudentId = null): int
    {
        $query = $this->model->newQuery()
            ->where('class_offering_id', $classOfferingId)
            ->where('status', 'active');

        if ($exceptStudentId !== null) {
            $query->where('student_id', '!=', $exceptStudentId);
        }

        return $query->count();
    }
}
