<?php

namespace App\Repositories;

use App\Contracts\Repositories\AttendanceSessionRepository as AttendanceSessionRepositoryContract;
use App\Models\AttendanceSession;
use App\Support\AcademicScope;

class AttendanceSessionRepository extends BaseRepository implements AttendanceSessionRepositoryContract
{
    public function __construct(AttendanceSession $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['classOffering.course', 'classOffering.semester', 'classOffering.studyProgram'])
            ->withCount('attendances')
            ->orderByDesc('session_date')
            ->orderByDesc('meeting_no')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['classOffering.course', 'classOffering.semester', 'classOffering.studyProgram'])
            ->withCount('attendances')
            ->orderByDesc('session_date')
            ->orderByDesc('meeting_no');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studentId !== null) {
            return $query
                ->whereHas('attendances', fn ($attendance) => $attendance->where('student_id', $scope->studentId))
                ->get();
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
}
