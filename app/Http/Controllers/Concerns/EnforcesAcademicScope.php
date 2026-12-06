<?php

namespace App\Http\Controllers\Concerns;

use App\Models\ClassOffering;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\StudyProgram;
use App\Services\AcademicScopeService;
use App\Support\AcademicScope;

trait EnforcesAcademicScope
{
    protected function academicScope(): AcademicScope
    {
        return app(AcademicScopeService::class)->for(auth()->user());
    }

    protected function ensureProgramInScope(?int $studyProgramId): void
    {
        $scope = $this->academicScope();

        if ($scope->all) {
            return;
        }

        if ($scope->studyProgramId !== null
            && $studyProgramId !== null
            && (int) $scope->studyProgramId === (int) $studyProgramId) {
            return;
        }

        if ($scope->facultyId !== null && $studyProgramId !== null) {
            $facultyId = StudyProgram::whereKey($studyProgramId)->value('faculty_id');

            if ($facultyId !== null && (int) $facultyId === (int) $scope->facultyId) {
                return;
            }
        }

        abort(403, 'Anda tidak memiliki akses ke data program studi ini.');
    }

    protected function ensureOfferingAccessible(ClassOffering $offering, bool $allowStudentParticipant = false): void
    {
        $scope = $this->academicScope();

        if ($scope->all) {
            return;
        }

        if ($scope->lecturerId !== null) {
            $teaches = $offering->teachingAssignments()
                ->where('lecturer_id', $scope->lecturerId)
                ->where('is_active', true)
                ->exists();

            if ($teaches) {
                return;
            }

            abort(403, 'Anda hanya dapat mengakses kelas yang Anda ampu.');
        }

        if ($scope->studentId !== null) {
            if ($allowStudentParticipant
                && $offering->participants()
                    ->where('student_id', $scope->studentId)
                    ->where('status', 'active')
                    ->exists()) {
                return;
            }

            abort(403, 'Anda tidak memiliki akses ke kelas ini.');
        }

        if ($scope->studyProgramId !== null
            && (int) $offering->study_program_id === (int) $scope->studyProgramId) {
            return;
        }

        if ($scope->facultyId !== null) {
            $facultyId = StudyProgram::whereKey($offering->study_program_id)->value('faculty_id');

            if ($facultyId !== null && (int) $facultyId === (int) $scope->facultyId) {
                return;
            }
        }

        abort(403, 'Anda tidak memiliki akses ke kelas ini.');
    }

    protected function ensureRecordInScope(object $record, string $programAttribute = 'study_program_id'): void
    {
        $scope = $this->academicScope();

        if ($scope->lecturerId !== null && $record instanceof Lecturer && (int) $record->getKey() === (int) $scope->lecturerId) {
            return;
        }

        if ($scope->studentId !== null && $record instanceof Student && (int) $record->getKey() === (int) $scope->studentId) {
            return;
        }

        $this->ensureProgramInScope(data_get($record, $programAttribute));
    }
}
