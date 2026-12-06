<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Models\ClassOffering;
use App\Models\ClassParticipant;
use App\Models\CourseGrade;
use App\Models\StudentAssessment;
use App\Services\AcademicScopeService;
use App\Services\AttendanceService;
use App\Services\ClassOfferingService;
use App\Services\CourseGradeService;
use App\Services\StudentAssessmentService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CourseGradeController extends Controller
{
    use EnforcesAcademicScope;

    public function __construct(
        protected CourseGradeService $courseGradeService,
        protected StudentAssessmentService $studentAssessmentService,
        protected AttendanceService $attendanceService,
        protected ClassOfferingService $classOfferingService,
        protected AcademicScopeService $scopeService
    ) {}

    public function index()
    {
        $scope = $this->scopeService->for(auth()->user());
        $role = auth()->user()->role?->slug;

        if ($role === 'mahasiswa' || $scope->studentId !== null) {
            return view('pages.operations.course-grades-index', [
                'title' => 'Nilai Saya',
                'studentMode' => true,
                'grades' => $this->courseGradeService->allForScope($scope),
                'offerings' => collect(),
            ]);
        }

        $offerings = $this->accessibleOfferings();

        return view('pages.operations.course-grades-index', [
            'title' => 'Input Nilai',
            'studentMode' => false,
            'grades' => collect(),
            'offerings' => $offerings,
        ]);
    }

    public function finalization()
    {
        return view('pages.operations.course-grade-finalization', [
            'title' => 'Finalisasi Nilai',
            'grades' => $this->courseGradeService->allForScope($this->scopeService->for(auth()->user()))
                ->whereIn('status', ['draft', 'finalized', 'published'])
                ->values(),
            'offerings' => $this->accessibleOfferings(),
            'canPublish' => $this->canPublish(),
        ]);
    }

    public function gradebook(int $offeringId)
    {
        $offering = $this->classOfferingService->find($offeringId);
        $this->ensureOfferingAccessible($offering);

        $offering->load(['course', 'semester', 'studyProgram', 'assessmentComponents', 'teachingAssignments.lecturer']);

        $participants = ClassParticipant::query()
            ->where('class_offering_id', $offering->id)
            ->where('status', 'active')
            ->with('student')
            ->get()
            ->sortBy(fn ($participant) => $participant->student?->name)
            ->values();

        $componentIds = $offering->assessmentComponents->pluck('id')->all();
        $assessments = StudentAssessment::query()
            ->whereIn('assessment_component_id', $componentIds)
            ->get()
            ->groupBy('student_id');

        $grades = CourseGrade::query()
            ->where('class_offering_id', $offering->id)
            ->get()
            ->keyBy('student_id');

        $activeComponents = $offering->assessmentComponents->where('is_active', true)->values();
        $totalWeight = round((float) $activeComponents->sum('weight'), 2);

        return view('pages.operations.course-gradebook', [
            'title' => 'Input Nilai',
            'offering' => $offering,
            'participants' => $participants,
            'components' => $activeComponents,
            'assessments' => $assessments,
            'grades' => $grades,
            'totalWeight' => $totalWeight,
            'canInput' => $this->canInputScores(),
        ]);
    }

    public function saveScores(Request $request, int $offeringId)
    {
        $offering = $this->classOfferingService->find($offeringId);
        $this->ensureOfferingAccessible($offering);
        $this->ensureCanInputScores();

        $validated = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['nullable', 'array'],
            'scores.*.*' => ['nullable', 'numeric'],
        ]);

        try {
            $saved = $this->studentAssessmentService->saveForOffering(
                $offeringId,
                $validated['scores'],
                auth()->id()
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "{$saved} nilai komponen berhasil disimpan.");
    }

    public function finalizeOffering(int $offeringId)
    {
        $offering = $this->classOfferingService->find($offeringId);
        $this->ensureOfferingAccessible($offering);
        $this->ensureCanFinalize();

        try {
            $this->courseGradeService->finalizeOffering($offeringId, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        $message = 'Nilai kelas berhasil difinalisasi.';
        $belowMinimum = $this->studentsBelowAttendanceMinimum($offering);

        if ($belowMinimum !== []) {
            $threshold = rtrim(rtrim(number_format((float) get_setting('academic.min_attendance_percentage', 75), 2, '.', ''), '0'), '.');
            $message .= " Perhatian: kehadiran di bawah {$threshold}% untuk ".implode(', ', $belowMinimum).' (tidak memblokir finalisasi).';
        }

        return back()->with('success', $message);
    }

    public function finalizeStudent(int $gradeId)
    {
        $grade = $this->courseGradeService->find($gradeId);
        $this->ensureOfferingAccessible($grade->classOffering);
        $this->ensureCanFinalize();

        try {
            $this->courseGradeService->finalizeStudent($gradeId, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Nilai mahasiswa berhasil difinalisasi.');
    }

    public function publishOffering(int $offeringId)
    {
        $offering = $this->classOfferingService->find($offeringId);
        $this->ensureOfferingAccessible($offering);
        $this->ensureCanPublish();

        try {
            $count = $this->courseGradeService->publishOffering($offeringId, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "{$count} nilai berhasil dipublikasi.");
    }

    public function publishStudent(int $gradeId)
    {
        $grade = $this->courseGradeService->find($gradeId);
        $this->ensureOfferingAccessible($grade->classOffering);
        $this->ensureCanPublish();

        try {
            $this->courseGradeService->publishStudent($gradeId, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Nilai mahasiswa berhasil dipublikasi.');
    }

    public function reopen(Request $request, int $gradeId)
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Alasan reopen nilai wajib diisi.',
        ]);

        $grade = $this->courseGradeService->find($gradeId);
        $this->ensureOfferingAccessible($grade->classOffering);
        $this->ensureCanPublish();

        try {
            $this->courseGradeService->reopen($gradeId, $request->input('reason'), auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Nilai berhasil dibuka kembali menjadi draft.');
    }

    protected function accessibleOfferings()
    {
        $scope = $this->scopeService->for(auth()->user());
        $offerings = $this->classOfferingService->allForScope($scope);

        if ($scope->lecturerId !== null) {
            $offerings = $offerings->filter(
                fn ($offering) => $offering->teachingAssignments->contains(
                    fn ($assignment) => (int) $assignment->lecturer_id === (int) $scope->lecturerId && $assignment->is_active
                )
            );
        }

        return $offerings->values();
    }

    protected function studentsBelowAttendanceMinimum(ClassOffering $offering): array
    {
        $threshold = (float) get_setting('academic.min_attendance_percentage', 75);
        $names = [];

        $participants = ClassParticipant::query()
            ->where('class_offering_id', $offering->id)
            ->where('status', 'active')
            ->with('student')
            ->get();

        foreach ($participants as $participant) {
            $percentage = $this->attendanceService->percentageForStudent($offering->id, $participant->student_id);

            if ($percentage !== null && $percentage < $threshold) {
                $names[] = $participant->student->name.' ('.rtrim(rtrim(number_format($percentage, 2, '.', ''), '0'), '.').'%)';
            }
        }

        return $names;
    }

    protected function canInputScores(): bool
    {
        $role = auth()->user()->role?->slug;

        return in_array($role, ['super-admin', 'admin', 'admin-akademik', 'dosen'], true);
    }

    protected function ensureCanInputScores(): void
    {
        if (! $this->canInputScores()) {
            abort(403, 'Anda tidak memiliki izin untuk menginput nilai.');
        }
    }

    protected function canFinalize(): bool
    {
        $role = auth()->user()->role?->slug;

        return in_array($role, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi', 'dosen'], true);
    }

    protected function ensureCanFinalize(): void
    {
        if (! $this->canFinalize()) {
            abort(403, 'Anda tidak memiliki izin untuk memfinalisasi nilai.');
        }
    }

    protected function canPublish(): bool
    {
        $role = auth()->user()->role?->slug;

        return in_array($role, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi'], true);
    }

    protected function ensureCanPublish(): void
    {
        if (! $this->canPublish()) {
            abort(403, 'Publikasi dan reopen nilai hanya dapat dilakukan admin prodi/akademik.');
        }
    }
}
