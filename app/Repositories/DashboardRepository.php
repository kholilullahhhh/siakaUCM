<?php

namespace App\Repositories;

use App\Contracts\Repositories\DashboardRepository as DashboardRepositoryContract;
use App\Models\AcademicCalendar;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\ClassOffering;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Lecturer;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentRegistration;
use App\Models\StudyPlanCard;
use App\Models\StudyProgram;
use App\Support\AcademicScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardRepository implements DashboardRepositoryContract
{
    public function activeSemester(): ?Semester
    {
        return Semester::query()
            ->with('academicYear')
            ->where('is_active', true)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->first();
    }

    public function academicYears(): Collection
    {
        return AcademicYear::query()->orderByDesc('start_date')->orderByDesc('id')->get();
    }

    public function semesters(?int $academicYearId = null): Collection
    {
        return Semester::query()
            ->with('academicYear')
            ->when($academicYearId, fn ($query) => $query->where('academic_year_id', $academicYearId))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();
    }

    public function faculties(AcademicScope $scope): Collection
    {
        $query = Faculty::query()->where('is_active', true)->orderBy('name');

        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            return $query->get();
        }

        if ($scope->facultyId !== null) {
            return $query->whereKey($scope->facultyId)->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query->whereHas('studyPrograms', fn ($program) => $program->whereKey($scope->studyProgramId))->get();
        }

        if ($scope->lecturerId !== null) {
            return $query
                ->whereHas('studyPrograms.lecturers', fn ($lecturer) => $lecturer->whereKey($scope->lecturerId))
                ->get();
        }

        if ($scope->studentId !== null) {
            return $query
                ->whereHas('studyPrograms.students', fn ($student) => $student->whereKey($scope->studentId))
                ->get();
        }

        return collect();
    }

    public function studyPrograms(AcademicScope $scope, ?int $facultyId = null): Collection
    {
        $query = StudyProgram::query()
            ->with('faculty')
            ->where('is_active', true)
            ->orderBy('name');

        if ($facultyId !== null) {
            $query->where('faculty_id', $facultyId);
        }

        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            return $query->get();
        }

        if ($scope->studyProgramId !== null) {
            return $query->whereKey($scope->studyProgramId)->get();
        }

        if ($scope->facultyId !== null) {
            return $query->where('faculty_id', $scope->facultyId)->get();
        }

        if ($scope->lecturerId !== null) {
            return $query->whereHas('lecturers', fn ($lecturer) => $lecturer->whereKey($scope->lecturerId))->get();
        }

        if ($scope->studentId !== null) {
            return $query->whereHas('students', fn ($student) => $student->whereKey($scope->studentId))->get();
        }

        return collect();
    }

    public function studentCounts(AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): array
    {
        $query = $this->scopedStudentQuery($scope, $facultyId, $studyProgramId);
        $counts = [];

        foreach (['active', 'inactive', 'leave', 'graduated', 'dropped_out'] as $status) {
            $counts[$status] = (clone $query)->where('students.status', $status)->count();
        }

        return [
            'total' => $counts['active'] + $counts['inactive'] + $counts['leave'] + $counts['graduated'] + $counts['dropped_out'],
            'active' => $counts['active'],
            'inactive' => $counts['inactive'],
            'leave' => $counts['leave'],
            'graduated' => $counts['graduated'],
            'dropped_out' => $counts['dropped_out'],
        ];
    }

    public function studentsByEntryYear(AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): Collection
    {
        return $this->scopedStudentQuery($scope, $facultyId, $studyProgramId)
            ->select('students.entry_year', DB::raw('COUNT(*) as total'))
            ->groupBy('students.entry_year')
            ->orderBy('students.entry_year')
            ->get();
    }

    public function studentsByFaculty(AcademicScope $scope): Collection
    {
        return $this->scopedStudentQuery($scope)
            ->select('faculties.id as faculty_id', 'faculties.name as faculty_name', DB::raw('COUNT(*) as total'))
            ->join('study_programs as sp', 'sp.id', '=', 'students.study_program_id')
            ->join('faculties', 'faculties.id', '=', 'sp.faculty_id')
            ->groupBy('faculties.id', 'faculties.name')
            ->orderBy('faculties.name')
            ->get();
    }

    public function studentsByProgram(AcademicScope $scope, ?int $facultyId = null): Collection
    {
        return $this->scopedStudentQuery($scope, $facultyId)
            ->select('sp.id as study_program_id', 'sp.name as study_program_name', 'faculties.name as faculty_name', DB::raw('COUNT(*) as total'))
            ->join('study_programs as sp', 'sp.id', '=', 'students.study_program_id')
            ->join('faculties', 'faculties.id', '=', 'sp.faculty_id')
            ->groupBy('sp.id', 'sp.name', 'faculties.name')
            ->orderBy('total', 'desc')
            ->orderBy('sp.name')
            ->get();
    }

    public function studentsByStatus(AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): Collection
    {
        return $this->scopedStudentQuery($scope, $facultyId, $studyProgramId)
            ->select('students.status', DB::raw('COUNT(*) as total'))
            ->groupBy('students.status')
            ->orderBy('students.status')
            ->get();
    }

    public function lecturerCount(AcademicScope $scope, ?int $studyProgramId = null): int
    {
        $query = Lecturer::query()->where('is_active', true);

        if ($studyProgramId !== null) {
            $query->where('study_program_id', $studyProgramId);
        }

        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            return $query->count();
        }

        if ($scope->lecturerId !== null) {
            return $query->whereKey($scope->lecturerId)->count();
        }

        if ($scope->studyProgramId !== null) {
            return $query->where('study_program_id', $scope->studyProgramId)->count();
        }

        if ($scope->facultyId !== null) {
            return $query->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))->count();
        }

        return 0;
    }

    public function facultyCount(AcademicScope $scope): int
    {
        return $this->faculties($scope)->count();
    }

    public function programCount(AcademicScope $scope, ?int $facultyId = null): int
    {
        return $this->studyPrograms($scope, $facultyId)->count();
    }

    public function courseCount(AcademicScope $scope, ?int $studyProgramId = null): int
    {
        $query = Course::query()->where('is_active', true);

        if ($studyProgramId !== null) {
            $query->where('study_program_id', $studyProgramId);
        }

        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            return $query->count();
        }

        if ($scope->studyProgramId !== null) {
            return $query->where('study_program_id', $scope->studyProgramId)->count();
        }

        if ($scope->facultyId !== null) {
            return $query->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))->count();
        }

        return 0;
    }

    public function offeringCount(?int $semesterId, AcademicScope $scope): int
    {
        $query = ClassOffering::query()->where('is_active', true);

        if ($semesterId !== null) {
            $query->where('semester_id', $semesterId);
        }

        $this->applyOfferingScope($query, $scope);

        return $query->count();
    }

    public function academicSummary(?int $semesterId, AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): array
    {
        $registrationQuery = StudentRegistration::query()
            ->when($semesterId !== null, fn ($query) => $query->where('semester_id', $semesterId));
        $this->applyStudentRelationScope($registrationQuery, $scope, $facultyId, $studyProgramId);

        $krsQuery = StudyPlanCard::query()
            ->when($semesterId !== null, fn ($query) => $query->where('semester_id', $semesterId));
        $this->applyStudyPlanScope($krsQuery, $scope, $facultyId, $studyProgramId);

        $krsCounts = $krsQuery->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');

        $activeStudents = $this->scopedStudentQuery($scope, $facultyId, $studyProgramId)
            ->where('students.status', 'active')
            ->count();
        $approvedRegistrations = (clone $registrationQuery)
            ->where('status', 'approved')
            ->whereHas('student', fn ($student) => $student->where('status', 'active'))
            ->count();

        return [
            'approved_registrations' => $approvedRegistrations,
            'not_registered' => max(0, $activeStudents - $approvedRegistrations),
            'krs_draft' => (int) ($krsCounts['draft'] ?? 0),
            'krs_submitted' => (int) ($krsCounts['submitted'] ?? 0),
            'krs_approved' => (int) ($krsCounts['approved'] ?? 0),
            'krs_rejected' => (int) ($krsCounts['rejected'] ?? 0),
            'krs_revised' => (int) ($krsCounts['revised'] ?? 0),
            'active_offerings' => $this->offeringCount($semesterId, $scope),
        ];
    }

    public function attendanceSummary(?int $semesterId, AcademicScope $scope): array
    {
        $query = Attendance::query()
            ->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendances.attendance_session_id')
            ->join('class_offerings', 'class_offerings.id', '=', 'attendance_sessions.class_offering_id')
            ->when($semesterId !== null, fn ($q) => $q->where('class_offerings.semester_id', $semesterId));

        if (! $scope->all && $scope->roleSlug !== 'admin-keuangan') {
            if ($scope->studentId !== null) {
                $query->where('attendances.student_id', $scope->studentId);
            } elseif ($scope->lecturerId !== null) {
                $query->whereExists(function ($exists) use ($scope) {
                    $exists->select(DB::raw(1))
                        ->from('teaching_assignments')
                        ->whereColumn('teaching_assignments.class_offering_id', 'class_offerings.id')
                        ->where('teaching_assignments.lecturer_id', $scope->lecturerId)
                        ->where('teaching_assignments.is_active', true);
                });
            } elseif ($scope->studyProgramId !== null) {
                $query->where('class_offerings.study_program_id', $scope->studyProgramId);
            } elseif ($scope->facultyId !== null) {
                $query->whereHas('attendanceSession.classOffering.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $counts = $query->select('attendances.status', DB::raw('COUNT(*) as total'))
            ->groupBy('attendances.status')
            ->pluck('total', 'status');

        $present = (int) ($counts['hadir'] ?? 0);
        $total = (int) $counts->sum();

        return [
            'hadir' => $present,
            'izin' => (int) ($counts['izin'] ?? 0),
            'sakit' => (int) ($counts['sakit'] ?? 0),
            'alpa' => (int) ($counts['alpa'] ?? 0),
            'total' => $total,
            'percentage' => $total > 0 ? round(($present / $total) * 100, 2) : 0.0,
        ];
    }

    public function recentActivities(AcademicScope $scope, ?int $currentUserId = null, int $limit = 8): Collection
    {
        $query = ActivityLog::query()->with('user.role')->latest('id');

        if (! $scope->all && $scope->roleSlug !== 'admin-keuangan') {
            if ($scope->studentId !== null || $scope->lecturerId !== null) {
                $query->where('user_id', $currentUserId);
            } elseif ($scope->studyProgramId !== null) {
                $query->whereHas('user', function ($user) use ($scope) {
                    $user->where('study_program_id', $scope->studyProgramId)
                        ->orWhereHas('studentProfile', fn ($student) => $student->where('study_program_id', $scope->studyProgramId))
                        ->orWhereHas('lecturerProfile', fn ($lecturer) => $lecturer->where('study_program_id', $scope->studyProgramId));
                });
            } elseif ($scope->facultyId !== null) {
                $query->whereHas('user', function ($user) use ($scope) {
                    $user->where('faculty_id', $scope->facultyId)
                        ->orWhereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                        ->orWhereHas('studentProfile.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId))
                        ->orWhereHas('lecturerProfile.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query->limit(max(1, $limit))->get();
    }

    public function academicCalendars(?int $semesterId): Collection
    {
        if ($semesterId === null) {
            return collect();
        }

        return AcademicCalendar::query()
            ->where('semester_id', $semesterId)
            ->where('is_active', true)
            ->orderBy('start_date')
            ->orderBy('end_date')
            ->get();
    }

    protected function scopedStudentQuery(AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): Builder
    {
        $query = Student::query();

        if ($facultyId !== null) {
            $query->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $facultyId));
        }

        if ($studyProgramId !== null) {
            $query->where('students.study_program_id', $studyProgramId);
        }

        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            return $query;
        }

        if ($scope->studentId !== null) {
            return $query->whereKey($scope->studentId);
        }

        if ($scope->lecturerId !== null) {
            return $query->whereHas('advisors', fn ($advisor) => $advisor->where('lecturers.id', $scope->lecturerId));
        }

        if ($scope->studyProgramId !== null) {
            return $query->where('students.study_program_id', $scope->studyProgramId);
        }

        if ($scope->facultyId !== null) {
            return $query->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
        }

        return $query->whereRaw('1 = 0');
    }

    protected function applyOfferingScope(Builder $query, AcademicScope $scope): void
    {
        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            return;
        }

        if ($scope->lecturerId !== null) {
            $query->whereHas('teachingAssignments', fn ($assignment) => $assignment->where('lecturer_id', $scope->lecturerId)->where('is_active', true));

            return;
        }

        if ($scope->studyProgramId !== null) {
            $query->where('study_program_id', $scope->studyProgramId);

            return;
        }

        if ($scope->facultyId !== null) {
            $query->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));

            return;
        }

        $query->whereRaw('1 = 0');
    }

    protected function applyStudentRelationScope(Builder $query, AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): void
    {
        $query->whereHas('student', function ($student) use ($scope, $facultyId, $studyProgramId) {
            if ($facultyId !== null) {
                $student->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $facultyId));
            }

            if ($studyProgramId !== null) {
                $student->where('study_program_id', $studyProgramId);
            }

            if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
                return;
            }

            if ($scope->studentId !== null) {
                $student->whereKey($scope->studentId);
            } elseif ($scope->lecturerId !== null) {
                $student->whereHas('advisors', fn ($advisor) => $advisor->where('lecturers.id', $scope->lecturerId));
            } elseif ($scope->studyProgramId !== null) {
                $student->where('study_program_id', $scope->studyProgramId);
            } elseif ($scope->facultyId !== null) {
                $student->whereHas('studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
            } else {
                $student->whereRaw('1 = 0');
            }
        });
    }

    protected function applyStudyPlanScope(Builder $query, AcademicScope $scope, ?int $facultyId = null, ?int $studyProgramId = null): void
    {
        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            $this->applyStudentRelationScope($query, new AcademicScope(all: true), $facultyId, $studyProgramId);

            return;
        }

        if ($scope->lecturerId !== null) {
            $query->where('academic_advisor_id', $scope->lecturerId);

            if ($facultyId !== null || $studyProgramId !== null) {
                $this->applyStudentRelationScope($query, new AcademicScope(all: true), $facultyId, $studyProgramId);
            }

            return;
        }

        $this->applyStudentRelationScope($query, $scope, $facultyId, $studyProgramId);
    }
}
