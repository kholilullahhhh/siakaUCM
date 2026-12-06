<?php

namespace App\Repositories;

use App\Contracts\Repositories\TranscriptSnapshotRepository as TranscriptSnapshotRepositoryContract;
use App\Models\TranscriptSnapshot;
use App\Support\AcademicScope;

class TranscriptSnapshotRepository extends BaseRepository implements TranscriptSnapshotRepositoryContract
{
    public function __construct(TranscriptSnapshot $model)
    {
        parent::__construct($model);
    }

    public function all()
    {
        return $this->model->newQuery()
            ->with(['student.studyProgram', 'generatedBy'])
            ->orderByDesc('generated_at')
            ->orderByDesc('id')
            ->get();
    }

    public function allForScope(AcademicScope $scope)
    {
        $query = $this->model->newQuery()
            ->with(['student.studyProgram', 'generatedBy'])
            ->orderByDesc('generated_at')
            ->orderByDesc('id');

        if ($scope->all) {
            return $query->get();
        }

        if ($scope->studentId !== null) {
            return $query->where('student_id', $scope->studentId)->get();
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
