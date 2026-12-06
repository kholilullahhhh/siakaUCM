<?php

namespace App\Repositories;

use App\Contracts\Repositories\ScheduleRepository as ScheduleRepositoryContract;
use App\Models\Schedule;
use App\Support\AcademicScope;

class ScheduleRepository extends BaseRepository implements ScheduleRepositoryContract
{
    public function __construct(Schedule $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['classOffering.course', 'classOffering.semester', 'classOffering.studyProgram', 'room'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['classOffering.course', 'classOffering.semester', 'classOffering.studyProgram', 'room'])
            ->orderBy('day_of_week')
            ->orderBy('start_time');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studentId !== null) {
            return $query
                ->whereHas('classOffering.participants', function ($participant) use ($scope) {
                    $participant->where('student_id', $scope->studentId)->where('status', 'active');
                })
                ->get();
        }

        if ($scope->lecturerId !== null) {
            return $query
                ->where(function ($builder) use ($scope) {
                    $builder->whereHas(
                        'classOffering.teachingAssignments',
                        fn ($assignment) => $assignment->where('lecturer_id', $scope->lecturerId)->where('is_active', true)
                    );

                    if ($scope->studyProgramId !== null) {
                        $builder->orWhereHas(
                            'classOffering',
                            fn ($offering) => $offering->where('study_program_id', $scope->studyProgramId)
                        );
                    }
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

    public function hasOverlappingRoom(int $roomId, int $dayOfWeek, string $startTime, string $endTime, ?int $exceptId = null): bool
    {
        $query = $this->model->newQuery()
            ->where('room_id', $roomId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        return $query->exists();
    }

    public function hasOverlappingOffering(int $classOfferingId, int $dayOfWeek, string $startTime, string $endTime, ?int $exceptId = null): bool
    {
        $query = $this->model->newQuery()
            ->where('class_offering_id', $classOfferingId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        return $query->exists();
    }

    public function hasOverlappingLecturer(array $lecturerIds, int $dayOfWeek, string $startTime, string $endTime, ?int $exceptId = null): bool
    {
        if ($lecturerIds === []) {
            return false;
        }

        $query = $this->model->newQuery()
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->whereHas('classOffering.teachingAssignments', function ($assignment) use ($lecturerIds) {
                $assignment->whereIn('lecturer_id', $lecturerIds)->where('is_active', true);
            });

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        return $query->exists();
    }
}
