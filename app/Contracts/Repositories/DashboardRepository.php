<?php

namespace App\Contracts\Repositories;

use App\Models\AcademicYear;
use App\Models\Semester;
use App\Support\AcademicScope;
use Illuminate\Support\Collection;

interface DashboardRepository
{
    public function activeSemester(): ?Semester;

    /** @return Collection<int, AcademicYear> */
    public function academicYears(): Collection;

    /** @return Collection<int, Semester> */
    public function semesters(?int $academicYearId = null): Collection;

    public function faculties(AcademicScope $scope): Collection;

    public function studyPrograms(AcademicScope $scope, ?int $facultyId = null): Collection;

    public function studentCounts(AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): array;

    public function studentsByEntryYear(AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): Collection;

    public function studentsByFaculty(AcademicScope $scope): Collection;

    public function studentsByProgram(AcademicScope $scope, ?int $facultyId = null): Collection;

    public function studentsByStatus(AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): Collection;

    public function lecturerCount(AcademicScope $scope, ?int $studyProgramId = null): int;

    public function facultyCount(AcademicScope $scope): int;

    public function programCount(AcademicScope $scope, ?int $facultyId = null): int;

    public function courseCount(AcademicScope $scope, ?int $studyProgramId = null): int;

    public function offeringCount(?int $semesterId, AcademicScope $scope): int;

    public function academicSummary(?int $semesterId, AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): array;

    public function attendanceSummary(?int $semesterId, AcademicScope $scope): array;

    public function recentActivities(AcademicScope $scope, ?int $currentUserId = null, int $limit = 8): Collection;

    public function academicCalendars(?int $semesterId): Collection;
}
