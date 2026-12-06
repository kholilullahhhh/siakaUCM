<?php

namespace App\Repositories;

use App\Contracts\Repositories\AttendanceRepository as AttendanceRepositoryContract;
use App\Models\Attendance;
use App\Support\AcademicScope;

class AttendanceRepository extends BaseRepository implements AttendanceRepositoryContract
{
    public function __construct(Attendance $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['attendanceSession.classOffering.course', 'student'])
            ->orderByDesc('attendance_session_id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['attendanceSession.classOffering.course', 'student'])
            ->orderByDesc('attendance_session_id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studentId !== null) {
            return $query->where('student_id', $scope->studentId)->get();
        }

        if ($scope->lecturerId !== null) {
            return $query
                ->whereHas('attendanceSession.classOffering.teachingAssignments', function ($assignment) use ($scope) {
                    $assignment->where('lecturer_id', $scope->lecturerId)->where('is_active', true);
                })
                ->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query
                ->whereHas('attendanceSession.classOffering', fn ($offering) => $offering->where('study_program_id', $scope->studyProgramId))
                ->get();
        }

        if ($scope->facultyId !== null) {
            return $query
                ->whereHas('attendanceSession.classOffering.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                ->get();
        }

        return collect();
    }
}
