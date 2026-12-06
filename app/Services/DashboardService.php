<?php

namespace App\Services;

use App\Models\Semester;
use App\Models\StudentBill;
use App\Models\StudyPlanCard;
use App\Models\User;
use App\Repositories\AnnouncementRepository;
use App\Repositories\LecturerRepository;
use App\Repositories\StudentRepository;

class DashboardService
{
    public function __construct(
        protected StudentRepository $studentRepository,
        protected LecturerRepository $lecturerRepository,
        protected AnnouncementRepository $announcementRepository,
        protected AcademicScopeService $scopeService
    ) {}

    public function summary(User $user): array
    {
        $scope = $this->scopeService->for($user);
        $activeSemester = Semester::query()->where('is_active', true)->orderByDesc('start_date')->first();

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
            'students_count' => $this->studentRepository->allForScope($scope)->count(),
            'lecturers_count' => $this->lecturerRepository->allForScope($scope)->count(),
            'pending_krs_count' => $pendingKrs,
            'unpaid_bills_count' => $unpaidBills,
            'visible_announcements_count' => $this->announcementRepository->visibleFor($user)->count(),
            'unread_notifications_count' => $user->unreadNotifications()->count(),
        ];
    }
}
