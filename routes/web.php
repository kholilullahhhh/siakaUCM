<?php

use App\Http\Controllers\AcademicCalendarController;
use App\Http\Controllers\AcademicLevelController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AssessmentComponentController;
use App\Http\Controllers\AttendanceSessionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingTypeController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\ClassOfferingController;
use App\Http\Controllers\ClassParticipantController;
use App\Http\Controllers\ClassTypeController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CourseGradeController;
use App\Http\Controllers\CoursePrerequisiteController;
use App\Http\Controllers\CurriculumController;
use App\Http\Controllers\CurriculumCourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacultyController;
use App\Http\Controllers\GradeScaleController;
use App\Http\Controllers\ImpersonateController;
use App\Http\Controllers\LecturerController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentRecordController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\SemesterResultController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentAcademicAdvisorController;
use App\Http\Controllers\StudentAcademicHistoryController;
use App\Http\Controllers\StudentBillController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentRegistrationController;
use App\Http\Controllers\StudyPlanCardController;
use App\Http\Controllers\StudyProgramController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\TeachingAssignmentController;
use App\Http\Controllers\TranscriptController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Auth Routes
Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('register', [AuthController::class, 'showRegister'])->name('register');
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    // Dashboard as home page
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // User CRUD routes
    Route::resource('user', UserController::class)->middleware('check.permission:user.index');

    // Role & Menu Management
    Route::resource('role', RoleController::class)->middleware('check.permission:role.index');
    Route::resource('menu', MenuController::class)->middleware('check.permission:menu.index');
    Route::get('permission', [PermissionController::class, 'index'])->name('permission.index')->middleware('check.permission:permission.index');
    Route::put('permission', [PermissionController::class, 'update'])->name('permission.update')->middleware('check.permission:permission.index');

    // Products CRUD routes
    Route::get('products/export/excel', [ProductsController::class, 'exportExcel'])->name('products.export.excel')->middleware('check.permission:products.index');
    Route::get('products/export/pdf', [ProductsController::class, 'exportPdf'])->name('products.export.pdf')->middleware('check.permission:products.index');
    Route::post('products/import/excel', [ProductsController::class, 'importExcel'])->name('products.import.excel')->middleware('check.permission:products.index');
    Route::resource('products', ProductsController::class)->middleware('check.permission:products.index');

    // Master Akademik
    Route::resource('academic-levels', AcademicLevelController::class)->except('show')->middleware('check.permission:academic-levels.index');
    Route::resource('faculties', FacultyController::class)->except('show')->middleware('check.permission:faculties.index');
    Route::resource('study-programs', StudyProgramController::class)->except('show')->middleware('check.permission:study-programs.index');
    Route::resource('academic-years', AcademicYearController::class)->except('show')->middleware('check.permission:academic-years.index');
    Route::resource('semesters', SemesterController::class)->except('show')->middleware('check.permission:semesters.index');
    Route::resource('academic-calendars', AcademicCalendarController::class)->except('show')->middleware('check.permission:academic-calendars.index');
    Route::resource('buildings', BuildingController::class)->except('show')->middleware('check.permission:buildings.index');
    Route::resource('rooms', RoomController::class)->except('show')->middleware('check.permission:rooms.index');
    Route::resource('class-types', ClassTypeController::class)->except('show')->middleware('check.permission:class-types.index');

    // Phase 3: SDM dan Kurikulum
    Route::get('students/export/excel', [StudentController::class, 'exportExcel'])->name('students.export.excel')->middleware('check.permission:students.index');
    Route::post('students/import/excel', [StudentController::class, 'importExcel'])->name('students.import.excel')->middleware('check.permission:students.index');
    Route::resource('students', StudentController::class)->except('show')->middleware('check.permission:students.index');
    Route::get('lecturers/export/excel', [LecturerController::class, 'exportExcel'])->name('lecturers.export.excel')->middleware('check.permission:lecturers.index');
    Route::post('lecturers/import/excel', [LecturerController::class, 'importExcel'])->name('lecturers.import.excel')->middleware('check.permission:lecturers.index');
    Route::resource('lecturers', LecturerController::class)->except('show')->middleware('check.permission:lecturers.index');
    Route::resource('student-advisors', StudentAcademicAdvisorController::class)->except('show')->middleware('check.permission:student-advisors.index');
    Route::resource('curriculums', CurriculumController::class)->except('show')->middleware('check.permission:curriculums.index');
    Route::resource('courses', CourseController::class)->except('show')->middleware('check.permission:courses.index');
    Route::resource('curriculum-courses', CurriculumCourseController::class)->except('show')->middleware('check.permission:curriculum-courses.index');
    Route::resource('course-prerequisites', CoursePrerequisiteController::class)->except('show')->middleware('check.permission:course-prerequisites.index');
    Route::resource('student-histories', StudentAcademicHistoryController::class)->except('show')->middleware('check.permission:student-histories.index');

    // Phase 4: Operasional Akademik
    Route::resource('class-offerings', ClassOfferingController::class)->except('show')->middleware('check.permission:class-offerings.index');
    Route::resource('teaching-assignments', TeachingAssignmentController::class)->except('show')->middleware('check.permission:teaching-assignments.index');
    Route::resource('schedules', ScheduleController::class)->except('show')->middleware('check.permission:schedules.index');
    Route::resource('class-participants', ClassParticipantController::class)->only('index')->middleware('check.permission:class-participants.index');
    Route::post('student-registrations/{student_registration}/submit', [StudentRegistrationController::class, 'submit'])->name('student-registrations.submit')->middleware('check.permission:student-registrations.index');
    Route::post('student-registrations/{student_registration}/approve', [StudentRegistrationController::class, 'approve'])->name('student-registrations.approve')->middleware('check.permission:student-registrations.index');
    Route::post('student-registrations/{student_registration}/reject', [StudentRegistrationController::class, 'reject'])->name('student-registrations.reject')->middleware('check.permission:student-registrations.index');
    Route::resource('student-registrations', StudentRegistrationController::class)->except('show')->middleware('check.permission:student-registrations.index');
    Route::get('study-plan-cards/approval', [StudyPlanCardController::class, 'approval'])->name('study-plan-cards.approval')->middleware('check.permission:study-plan-cards.approval');
    Route::post('study-plan-cards/{study_plan_card}/details', [StudyPlanCardController::class, 'addOffering'])->name('study-plan-cards.details.store')->middleware('check.permission:study-plan-cards.index');
    Route::delete('study-plan-cards/{study_plan_card}/details/{detail}', [StudyPlanCardController::class, 'dropOffering'])->name('study-plan-cards.details.drop')->middleware('check.permission:study-plan-cards.index');
    Route::post('study-plan-cards/{study_plan_card}/submit', [StudyPlanCardController::class, 'submit'])->name('study-plan-cards.submit')->middleware('check.permission:study-plan-cards.index');
    Route::post('study-plan-cards/{study_plan_card}/approve', [StudyPlanCardController::class, 'approve'])->name('study-plan-cards.approve')->middleware('check.permission:study-plan-cards.approval');
    Route::post('study-plan-cards/{study_plan_card}/reject', [StudyPlanCardController::class, 'reject'])->name('study-plan-cards.reject')->middleware('check.permission:study-plan-cards.approval');
    Route::post('study-plan-cards/{study_plan_card}/revise', [StudyPlanCardController::class, 'revise'])->name('study-plan-cards.revise')->middleware('check.permission:study-plan-cards.approval');
    Route::post('study-plan-cards/{study_plan_card}/reopen', [StudyPlanCardController::class, 'reopen'])->name('study-plan-cards.reopen')->middleware('check.permission:study-plan-cards.approval');
    Route::get('study-plan-cards/{study_plan_card}/print', [StudyPlanCardController::class, 'print'])->name('study-plan-cards.print')->middleware('check.permission:study-plan-cards.index');
    Route::resource('study-plan-cards', StudyPlanCardController::class)->only(['index', 'create', 'store', 'show'])->middleware('check.permission:study-plan-cards.index');

    // Phase 5: Presensi dan Penilaian
    Route::post('attendance-sessions/{attendance_session}/open', [AttendanceSessionController::class, 'open'])->name('attendance-sessions.open')->middleware('check.permission:attendance-sessions.index');
    Route::post('attendance-sessions/{attendance_session}/close', [AttendanceSessionController::class, 'close'])->name('attendance-sessions.close')->middleware('check.permission:attendance-sessions.index');
    Route::get('attendance-sessions/{attendance_session}/manage', [AttendanceSessionController::class, 'manage'])->name('attendance-sessions.manage')->middleware('check.permission:attendance-sessions.index');
    Route::post('attendance-sessions/{attendance_session}/attendances', [AttendanceSessionController::class, 'saveRecords'])->name('attendance-sessions.attendances.store')->middleware('check.permission:attendance-sessions.index');
    Route::post('attendance-sessions/{attendance_session}/attendances/correct', [AttendanceSessionController::class, 'correctRecords'])->name('attendance-sessions.attendances.correct')->middleware('check.permission:attendance-sessions.index');
    Route::resource('attendance-sessions', AttendanceSessionController::class)->except('show')->middleware('check.permission:attendance-sessions.index');
    Route::resource('grade-scales', GradeScaleController::class)->except('show')->middleware('check.permission:grade-scales.index');
    Route::resource('assessment-components', AssessmentComponentController::class)->except('show')->middleware('check.permission:assessment-components.index');
    Route::get('course-grades/finalization', [CourseGradeController::class, 'finalization'])->name('course-grades.finalization')->middleware('check.permission:course-grades.finalization');
    Route::post('course-grades/{class_offering}/scores', [CourseGradeController::class, 'saveScores'])->name('course-grades.scores.store')->middleware('check.permission:course-grades.index');
    Route::post('course-grades/offerings/{class_offering}/finalize', [CourseGradeController::class, 'finalizeOffering'])->name('course-grades.finalize-offering')->middleware('check.permission:course-grades.finalization');
    Route::post('course-grades/{course_grade}/finalize', [CourseGradeController::class, 'finalizeStudent'])->name('course-grades.finalize-student')->middleware('check.permission:course-grades.finalization');
    Route::post('course-grades/offerings/{class_offering}/publish', [CourseGradeController::class, 'publishOffering'])->name('course-grades.publish-offering')->middleware('check.permission:course-grades.finalization');
    Route::post('course-grades/{course_grade}/publish', [CourseGradeController::class, 'publishStudent'])->name('course-grades.publish-student')->middleware('check.permission:course-grades.finalization');
    Route::post('course-grades/{course_grade}/reopen', [CourseGradeController::class, 'reopen'])->name('course-grades.reopen')->middleware('check.permission:course-grades.finalization');
    Route::get('course-grades/{class_offering}/gradebook', [CourseGradeController::class, 'gradebook'])->name('course-grades.gradebook')->middleware('check.permission:course-grades.index');
    Route::get('course-grades', [CourseGradeController::class, 'index'])->name('course-grades.index')->middleware('check.permission:course-grades.index');

    // Phase 6: Hasil Akademik
    Route::post('semester-results/compute', [SemesterResultController::class, 'compute'])->name('semester-results.compute')->middleware('check.permission:semester-results.index');
    Route::post('semester-results/compute-semester', [SemesterResultController::class, 'computeSemester'])->name('semester-results.compute-semester')->middleware('check.permission:semester-results.index');
    Route::post('semester-results/{semester_result}/publish', [SemesterResultController::class, 'publish'])->name('semester-results.publish')->middleware('check.permission:semester-results.index');
    Route::get('semester-results/{semester_result}/print', [SemesterResultController::class, 'print'])->name('semester-results.print')->middleware('check.permission:semester-results.index');
    Route::get('semester-results', [SemesterResultController::class, 'index'])->name('semester-results.index')->middleware('check.permission:semester-results.index');
    Route::get('semester-results/{semester_result}', [SemesterResultController::class, 'show'])->name('semester-results.show')->middleware('check.permission:semester-results.index');
    Route::get('transcripts/{student}/snapshots/{snapshot}/print', [TranscriptController::class, 'printSnapshot'])->name('transcripts.snapshots.print')->middleware('check.permission:transcripts.index');
    Route::get('transcripts/{student}/snapshots/{snapshot}', [TranscriptController::class, 'showSnapshot'])->name('transcripts.snapshots.show')->middleware('check.permission:transcripts.index');
    Route::post('transcripts/{student}/snapshots', [TranscriptController::class, 'storeSnapshot'])->name('transcripts.snapshots.store')->middleware('check.permission:transcripts.index');
    Route::get('transcripts/{student}/print', [TranscriptController::class, 'print'])->name('transcripts.print')->middleware('check.permission:transcripts.index');
    Route::get('transcripts/{student}', [TranscriptController::class, 'show'])->name('transcripts.show')->middleware('check.permission:transcripts.index');
    Route::get('transcripts', [TranscriptController::class, 'index'])->name('transcripts.index')->middleware('check.permission:transcripts.index');

    // Phase 7: Pendukung
    Route::resource('billing-types', BillingTypeController::class)->except('show')->middleware('check.permission:billing-types.index');
    Route::post('student-bills/generate', [StudentBillController::class, 'generate'])->name('student-bills.generate')->middleware('check.permission:student-bills.index');
    Route::resource('student-bills', StudentBillController::class)->except('show')->middleware('check.permission:student-bills.index');
    Route::post('payment-records/{payment_record}/verify', [PaymentRecordController::class, 'verify'])->name('payment-records.verify')->middleware('check.permission:payment-records.index');
    Route::post('payment-records/{payment_record}/reject', [PaymentRecordController::class, 'reject'])->name('payment-records.reject')->middleware('check.permission:payment-records.index');
    Route::get('payment-records/{payment_record}/proof', [PaymentRecordController::class, 'proof'])->name('payment-records.proof')->middleware('check.permission:payment-records.index');
    Route::resource('payment-records', PaymentRecordController::class)->except('show', 'edit', 'update')->middleware('check.permission:payment-records.index');
    Route::resource('announcements', AnnouncementController::class)->middleware('check.permission:announcements.index');
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index')->middleware('check.permission:notifications.index');
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read')->middleware('check.permission:notifications.index');
    Route::post('notifications/{id}/mark-read', [NotificationController::class, 'markRead'])->name('notifications.mark-read')->middleware('check.permission:notifications.index');
    Route::get('reports/students/export', [ReportController::class, 'studentsExport'])->name('reports.students.export')->middleware('check.permission:reports.students.index');
    Route::get('reports/students', [ReportController::class, 'students'])->name('reports.students.index')->middleware('check.permission:reports.students.index');
    Route::get('reports/lecturers/export', [ReportController::class, 'lecturersExport'])->name('reports.lecturers.export')->middleware('check.permission:reports.lecturers.index');
    Route::get('reports/lecturers', [ReportController::class, 'lecturers'])->name('reports.lecturers.index')->middleware('check.permission:reports.lecturers.index');
    Route::get('reports/academic/export', [ReportController::class, 'academicExport'])->name('reports.academic.export')->middleware('check.permission:reports.academic.index');
    Route::get('reports/academic', [ReportController::class, 'academic'])->name('reports.academic.index')->middleware('check.permission:reports.academic.index');
    Route::get('reports/finance/export', [ReportController::class, 'financeExport'])->name('reports.finance.export')->middleware('check.permission:reports.finance.index');
    Route::get('reports/finance', [ReportController::class, 'finance'])->name('reports.finance.index')->middleware('check.permission:reports.finance.index');

    // Activity Log
    Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index')->middleware('check.permission:activity-log.index');
    Route::get('activity-log/data', [ActivityLogController::class, 'getData'])->name('activity-log.data')->middleware('check.permission:activity-log.index');
    Route::get('activity-log/statistics', [ActivityLogController::class, 'statistics'])->name('activity-log.statistics')->middleware('check.permission:activity-log.index');

    // Website Settings
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index')->middleware('check.permission:settings.index');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update')->middleware('check.permission:settings.index');
    Route::get('settings/clear-cache', [SettingController::class, 'clearCache'])->name('settings.clear-cache')->middleware('check.permission:settings.index');

    // Personal Profile
    Route::get('profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::post('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Impersonate Features
    Route::post('impersonate/start/{id}', [ImpersonateController::class, 'start'])->name('impersonate.start');
    Route::post('impersonate/stop', [ImpersonateController::class, 'stop'])->name('impersonate.stop');

    // System Status & Backup
    Route::get('system/health', [SystemController::class, 'health'])->name('system.health')->middleware('check.permission:system.health');
    Route::get('system/backup', [SystemController::class, 'backup'])->name('system.backup')->middleware('check.permission:system.health');
});
