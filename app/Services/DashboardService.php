<?php

namespace App\Services;

use App\Contracts\Repositories\DashboardRepository;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\StudyPlanCard;
use App\Models\User;
use App\Repositories\AnnouncementRepository;

class DashboardService
{
    public function __construct(
        protected DashboardRepository $dashboardRepository,
        protected AnnouncementRepository $announcementRepository,
        protected AcademicScopeService $scopeService
    ) {}

    public function dashboardData(User $user, array $filters = []): array
    {
        $scope = $this->scopeService->for($user);

        $academicYearId = $this->positiveInt($filters['academic_year_id'] ?? null);
        $semesterId = $this->positiveInt($filters['semester_id'] ?? null);
        $facultyId = $this->positiveInt($filters['faculty_id'] ?? null);
        $studyProgramId = $this->positiveInt($filters['study_program_id'] ?? null);

        $academicYears = $this->dashboardRepository->academicYears();
        if ($academicYearId !== null && ! $academicYears->contains('id', $academicYearId)) {
            $academicYearId = null;
        }

        $semesters = $this->dashboardRepository->semesters($academicYearId);
        if ($semesterId !== null && ! $semesters->contains('id', $semesterId)) {
            $semesterId = null;
        }

        $faculties = $this->dashboardRepository->faculties($scope);
        if ($facultyId !== null && ! $faculties->contains('id', $facultyId)) {
            $facultyId = null;
        }

        $studyPrograms = $this->dashboardRepository->studyPrograms($scope, $facultyId);
        if ($studyProgramId !== null && ! $studyPrograms->contains('id', $studyProgramId)) {
            $studyProgramId = null;
        }

        $activeSemester = $this->dashboardRepository->activeSemester();
        $selectedSemester = $semesterId !== null
            ? $semesters->firstWhere('id', $semesterId)
            : ($activeSemester !== null && ($academicYearId === null || (int) $activeSemester->academic_year_id === $academicYearId)
                ? $activeSemester
                : $semesters->first());

        $selectedSemesterId = $selectedSemester?->id;
        $studentStats = $this->dashboardRepository->studentCounts($scope, $facultyId, $studyProgramId);

        $entryYears = $this->dashboardRepository->studentsByEntryYear($scope, $facultyId, $studyProgramId);
        $byFaculty = $this->dashboardRepository->studentsByFaculty($scope);
        $byProgram = $this->dashboardRepository->studentsByProgram($scope, $facultyId);
        $byStatus = $this->dashboardRepository->studentsByStatus($scope, $facultyId, $studyProgramId);
        $attendance = $this->dashboardRepository->attendanceSummary($selectedSemesterId, $scope);
        $academic = $this->dashboardRepository->academicSummary($selectedSemesterId, $scope, $facultyId, $studyProgramId);

        $statusLabels = Student::STATUSES;
        $statusChart = collect($statusLabels)
            ->map(function ($label, $status) use ($byStatus) {
                $row = $byStatus->firstWhere('status', $status);

                return [
                    'label' => $label,
                    'value' => (int) ($row->total ?? 0),
                ];
            })
            ->values();

        $activities = $this->dashboardRepository->recentActivities($scope, $user->id, 8)
            ->map(function ($activity) {
                $module = $activity->subject_type
                    ? class_basename($activity->subject_type)
                    : 'Sistem';

                return [
                    'activity' => $activity->description ?: $activity->action_label,
                    'user' => $activity->user?->name ?? 'Sistem',
                    'module' => $module,
                    'time' => $activity->created_at,
                    'status' => $activity->action_label,
                ];
            })
            ->values();

        return [
            'user' => $user,
            'greeting_name' => $user->name,
            'university_name' => 'Universitas Cokroaminoto Makassar:UCM',
            'active_semester' => $activeSemester,
            'selected_semester' => $selectedSemester,
            'filters' => [
                'academic_year_id' => $academicYearId,
                'semester_id' => $selectedSemesterId,
                'faculty_id' => $facultyId,
                'study_program_id' => $studyProgramId,
            ],
            'options' => [
                'academic_years' => $academicYears,
                'semesters' => $semesters,
                'faculties' => $faculties,
                'study_programs' => $studyPrograms,
            ],
            'stats' => [
                'students_total' => $studentStats['total'],
                'students_active' => $studentStats['active'],
                'students_inactive' => $studentStats['inactive'],
                'students_leave' => $studentStats['leave'],
                'lecturers_total' => $this->dashboardRepository->lecturerCount($scope, $studyProgramId),
                'faculties_total' => $this->dashboardRepository->facultyCount($scope),
                'programs_total' => $this->dashboardRepository->programCount($scope, $facultyId),
                'courses_total' => $this->dashboardRepository->courseCount($scope, $studyProgramId),
                'offerings_total' => $this->dashboardRepository->offeringCount($selectedSemesterId, $scope),
            ],
            'charts' => [
                'students_by_entry_year' => [
                    'labels' => $entryYears->pluck('entry_year')->map(fn ($year) => (string) $year)->all(),
                    'values' => $entryYears->pluck('total')->map(fn ($value) => (int) $value)->all(),
                ],
                'students_by_faculty' => [
                    'labels' => $byFaculty->pluck('faculty_name')->all(),
                    'values' => $byFaculty->pluck('total')->map(fn ($value) => (int) $value)->all(),
                ],
                'students_by_program' => [
                    'labels' => $byProgram->pluck('study_program_name')->all(),
                    'values' => $byProgram->pluck('total')->map(fn ($value) => (int) $value)->all(),
                ],
                'students_by_status' => [
                    'labels' => $statusChart->pluck('label')->all(),
                    'values' => $statusChart->pluck('value')->map(fn ($value) => (int) $value)->all(),
                ],
                'attendance' => [
                    'labels' => ['Hadir', 'Izin', 'Sakit', 'Alpa'],
                    'values' => [$attendance['hadir'], $attendance['izin'], $attendance['sakit'], $attendance['alpa']],
                ],
            ],
            'academic' => $academic,
            'attendance' => $attendance,
            'activities' => $activities,
            'calendars' => $this->dashboardRepository->academicCalendars($selectedSemesterId),
            'quick_actions' => $this->quickActions($user),
            'unread_notifications_count' => $user->unreadNotifications()->count(),
        ];
    }

    public function summary(User $user): array
    {
        $scope = $this->scopeService->for($user);
        $activeSemester = $this->dashboardRepository->activeSemester();
        $studentStats = $this->dashboardRepository->studentCounts($scope);

        $pendingKrs = StudyPlanCard::query()
            ->where('status', 'submitted')
            ->when($activeSemester, fn ($query) => $query->where('semester_id', $activeSemester->id))
            ->when(! $scope->all, function ($query) use ($scope) {
                if ($scope->lecturerId !== null) {
                    $query->where('academic_advisor_id', $scope->lecturerId);
                } elseif ($scope->studyProgramId !== null) {
                    $query->whereHas('student', fn ($student) => $student->where('study_program_id', $scope->studyProgramId));
                } elseif ($scope->facultyId !== null) {
                    $query->whereHas('student.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
                } elseif ($scope->studentId !== null) {
                    $query->where('student_id', $scope->studentId);
                }
            })
            ->count();

        $unpaidBills = StudentBill::query()
            ->whereIn('status', ['unpaid', 'partial'])
            ->when(! $scope->all && $scope->roleSlug !== 'admin-keuangan', function ($query) use ($scope) {
                if ($scope->studentId !== null) {
                    $query->where('student_id', $scope->studentId);
                } elseif ($scope->studyProgramId !== null) {
                    $query->whereHas('student', fn ($student) => $student->where('study_program_id', $scope->studyProgramId));
                } elseif ($scope->facultyId !== null) {
                    $query->whereHas('student.studyProgram', fn ($program) => $program->where('faculty_id', $scope->facultyId));
                } else {
                    $query->whereRaw('1 = 0');
                }
            })
            ->count();

        return [
            'active_semester' => $activeSemester,
            'students_count' => $studentStats['total'],
            'lecturers_count' => $this->dashboardRepository->lecturerCount($scope),
            'pending_krs_count' => $pendingKrs,
            'unpaid_bills_count' => $unpaidBills,
            'visible_announcements_count' => $this->announcementRepository->visibleFor($user)->count(),
            'unread_notifications_count' => $user->unreadNotifications()->count(),
        ];
    }

    protected function quickActions(User $user): array
    {
        $actions = [
            ['label' => 'Tambah Mahasiswa', 'route' => 'students.create', 'slug' => 'students.index', 'action' => 'create', 'icon' => 'ri-user-add-line'],
            ['label' => 'Tambah Dosen', 'route' => 'lecturers.create', 'slug' => 'lecturers.index', 'action' => 'create', 'icon' => 'ri-user-voice-line'],
            ['label' => 'Tambah Fakultas', 'route' => 'faculties.create', 'slug' => 'faculties.index', 'action' => 'create', 'icon' => 'ri-building-2-line'],
            ['label' => 'Tambah Program Studi', 'route' => 'study-programs.create', 'slug' => 'study-programs.index', 'action' => 'create', 'icon' => 'ri-book-open-line'],
            ['label' => 'Tambah Mata Kuliah', 'route' => 'courses.create', 'slug' => 'courses.index', 'action' => 'create', 'icon' => 'ri-book-marked-line'],
            ['label' => 'Kelola Kurikulum', 'route' => 'curriculums.index', 'slug' => 'curriculums.index', 'action' => 'read', 'icon' => 'ri-book-2-line'],
            ['label' => 'Kelola Semester', 'route' => 'semesters.index', 'slug' => 'semesters.index', 'action' => 'read', 'icon' => 'ri-calendar-2-line'],
            ['label' => 'Kelola Tahun Akademik', 'route' => 'academic-years.index', 'slug' => 'academic-years.index', 'action' => 'read', 'icon' => 'ri-calendar-line'],
            ['label' => 'Lihat Laporan Akademik', 'route' => 'reports.academic.index', 'slug' => 'reports.academic.index', 'action' => 'read', 'icon' => 'ri-bar-chart-line'],
            ['label' => 'Lihat Semua Aktivitas', 'route' => 'activity-log.index', 'slug' => 'activity-log.index', 'action' => 'read', 'icon' => 'ri-history-line'],
        ];

        return collect($actions)
            ->filter(fn ($action) => $user->hasPermission($action['slug'], $action['action']))
            ->values()
            ->all();
    }

    protected function positiveInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $int = (int) $value;

        return $int > 0 ? $int : null;
    }
}
