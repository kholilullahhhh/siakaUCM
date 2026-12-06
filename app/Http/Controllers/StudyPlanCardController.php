<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudyPlanCardRequest;
use App\Models\Student;
use App\Models\StudyPlanCard;
use App\Models\StudyProgram;
use App\Services\AcademicScopeService;
use App\Services\ClassOfferingService;
use App\Services\LecturerService;
use App\Services\SemesterService;
use App\Services\StudentService;
use App\Services\StudyPlanCardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StudyPlanCardController extends Controller
{
    public function __construct(
        protected StudyPlanCardService $studyPlanService,
        protected StudentService $studentService,
        protected SemesterService $semesterService,
        protected LecturerService $lecturerService,
        protected ClassOfferingService $classOfferingService,
        protected AcademicScopeService $scopeService
    ) {}

    public function index()
    {
        $filters = [
            'semester_id' => request('semester_id'),
            'status' => request('status'),
        ];

        return view('pages.operations.study-plan-cards-index', [
            'title' => 'KRS',
            'data' => $this->studyPlanService->allForScope(
                $this->scopeService->for(auth()->user()),
                array_filter($filters, fn ($value) => $value !== null && $value !== '')
            ),
            'semesters' => $this->semesterService->all(),
            'filterValues' => $filters,
            'approvalMode' => false,
        ]);
    }

    public function approval()
    {
        return view('pages.operations.study-plan-cards-index', [
            'title' => 'Approval KRS',
            'data' => $this->studyPlanService->allForScope(
                $this->scopeService->for(auth()->user()),
                ['status' => 'submitted']
            ),
            'semesters' => $this->semesterService->all(),
            'filterValues' => [],
            'approvalMode' => true,
        ]);
    }

    public function create()
    {
        $scope = $this->scopeService->for(auth()->user());

        return view('pages.operations.study-plan-card-form', [
            'title' => 'KRS',
            'students' => $this->studentService->allForScope($scope),
            'semesters' => $this->semesterService->all(),
            'lecturers' => $this->lecturerService->all(),
        ]);
    }

    public function store(StudyPlanCardRequest $request)
    {
        $data = $request->validated();
        $this->ensureStudentInScope((int) $data['student_id']);

        try {
            $card = $this->studyPlanService->create($data, auth()->id());
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('study-plan-cards.show', $card)
            ->with('success', 'KRS berhasil dibuat. Silakan pilih mata kuliah.');
    }

    public function show(int $id)
    {
        $card = $this->studyPlanService->find($id);
        $this->ensureCardVisible($card);

        $card->load([
            'student.curriculum',
            'semester.academicYear',
            'academicAdvisor',
            'details.classOffering.course',
            'details.classOffering.schedules.room',
            'details.classOffering.room',
            'histories.actedBy',
        ]);

        $availableOfferings = $this->classOfferingService->all()
            ->where('semester_id', $card->semester_id)
            ->where('study_program_id', $card->student->study_program_id)
            ->where('is_active', true)
            ->values();

        return view('pages.operations.study-plan-card-show', [
            'title' => 'KRS',
            'card' => $card,
            'availableOfferings' => $availableOfferings,
            'maxSks' => $this->studyPlanService->maxSks(),
            'canEdit' => $this->canEditPlan($card),
            'canReview' => $this->canReviewPlan($card),
            'canReopen' => $this->canReopenPlan($card),
        ]);
    }

    public function addOffering(Request $request, int $id)
    {
        $request->validate([
            'class_offering_id' => ['required', 'integer', 'exists:class_offerings,id'],
        ]);

        $card = $this->studyPlanService->find($id);
        $this->ensureCardVisible($card);
        $this->ensureCanEdit($card);

        try {
            $this->studyPlanService->addOffering($id, (int) $request->input('class_offering_id'), auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Mata kuliah berhasil ditambahkan ke KRS.');
    }

    public function dropOffering(int $id, int $detail)
    {
        $card = $this->studyPlanService->find($id);
        $this->ensureCardVisible($card);
        $this->ensureCanEdit($card);

        try {
            $this->studyPlanService->dropOffering($id, $detail, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Mata kuliah berhasil dihapus dari KRS.');
    }

    public function submit(int $id)
    {
        $card = $this->studyPlanService->find($id);
        $this->ensureCardVisible($card);
        $this->ensureCanEdit($card);

        try {
            $this->studyPlanService->submit($id, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'KRS berhasil diajukan untuk diperiksa.');
    }

    public function approve(int $id)
    {
        $card = $this->studyPlanService->find($id);
        $this->ensureCardVisible($card);
        $this->ensureCanReview($card, true);

        try {
            $this->studyPlanService->approve($id, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'KRS berhasil disetujui dan peserta kelas telah dibuat.');
    }

    public function reject(Request $request, int $id)
    {
        $request->validate(['reason' => ['required', 'string', 'max:1000']], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $card = $this->studyPlanService->find($id);
        $this->ensureCardVisible($card);
        $this->ensureCanReview($card, true);

        try {
            $this->studyPlanService->reject($id, $request->input('reason'), auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'KRS berhasil ditolak.');
    }

    public function revise(Request $request, int $id)
    {
        $request->validate(['reason' => ['required', 'string', 'max:1000']], [
            'reason.required' => 'Alasan revisi wajib diisi.',
        ]);

        $card = $this->studyPlanService->find($id);
        $this->ensureCardVisible($card);
        $this->ensureCanReview($card, true);

        try {
            $this->studyPlanService->requestRevision($id, $request->input('reason'), auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'KRS dikembalikan untuk revisi.');
    }

    public function reopen(Request $request, int $id)
    {
        $request->validate(['reason' => ['required', 'string', 'max:1000']], [
            'reason.required' => 'Alasan pembukaan kembali KRS wajib diisi.',
        ]);

        $card = $this->studyPlanService->find($id);
        $this->ensureCardVisible($card);
        $this->ensureCanReopen($card);

        try {
            $this->studyPlanService->reopenApproved($id, $request->input('reason'), auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'KRS berhasil dibuka kembali untuk revisi.');
    }

    public function print(int $id)
    {
        $card = $this->studyPlanService->find($id);
        $this->ensureCardVisible($card);

        if ($card->status !== 'approved') {
            return back()->with('error', 'KRS yang belum disetujui tidak dapat dicetak sebagai KRS final.');
        }

        $card->load([
            'student.studyProgram.faculty',
            'semester.academicYear',
            'academicAdvisor',
            'details.classOffering.course',
            'details.classOffering.schedules.room',
            'reviewedBy',
        ]);

        $pdf = Pdf::loadView('pages.operations.study-plan-print', ['card' => $card]);

        $filename = 'krs-'.$card->student->nim.'-'.str_replace(['/', '\\'], '-', $card->semester->code).'.pdf';

        return $pdf->download($filename);
    }

    protected function ensureStudentInScope(int $studentId): void
    {
        $student = Student::findOrFail($studentId);
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all) {
            return;
        }

        if ($scope->studentId !== null && (int) $scope->studentId === $studentId) {
            return;
        }

        if ($scope->studyProgramId !== null && (int) $student->study_program_id === (int) $scope->studyProgramId) {
            return;
        }

        if ($scope->facultyId !== null) {
            $facultyId = StudyProgram::whereKey($student->study_program_id)->value('faculty_id');

            if ($facultyId !== null && (int) $facultyId === (int) $scope->facultyId) {
                return;
            }
        }

        abort(403, 'Anda tidak memiliki akses ke data mahasiswa ini.');
    }

    protected function ensureCardVisible(StudyPlanCard $card): void
    {
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all) {
            return;
        }

        if ($scope->studentId !== null && (int) $card->student_id === (int) $scope->studentId) {
            return;
        }

        if ($scope->lecturerId !== null && $this->isCardAdvisor($card, $scope->lecturerId)) {
            return;
        }

        if ($scope->studyProgramId !== null && (int) $card->student->study_program_id === (int) $scope->studyProgramId) {
            return;
        }

        if ($scope->facultyId !== null) {
            $facultyId = StudyProgram::whereKey($card->student->study_program_id)->value('faculty_id');

            if ($facultyId !== null && (int) $facultyId === (int) $scope->facultyId) {
                return;
            }
        }

        abort(403, 'Anda tidak memiliki akses ke KRS ini.');
    }

    protected function ensureCanEdit(StudyPlanCard $card): void
    {
        if (! $this->canEditPlan($card, true)) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah KRS ini.');
        }
    }

    protected function canEditPlan(StudyPlanCard $card, bool $forbidden = false): bool
    {
        $role = auth()->user()->role?->slug;
        $scope = $this->scopeService->for(auth()->user());

        if ($role === 'mahasiswa') {
            return (int) $scope->studentId === (int) $card->student_id;
        }

        return in_array($role, ['super-admin', 'admin', 'admin-akademik'], true);
    }

    protected function ensureCanReview(StudyPlanCard $card, bool $forbidden = false): void
    {
        if (! $this->canReviewPlan($card)) {
            abort(403, 'Anda tidak memiliki izin untuk memeriksa KRS ini.');
        }
    }

    protected function canReviewPlan(StudyPlanCard $card): bool
    {
        $role = auth()->user()->role?->slug;
        $scope = $this->scopeService->for(auth()->user());

        if (in_array($role, ['super-admin', 'admin', 'admin-akademik'], true)) {
            return true;
        }

        if ($role === 'admin-prodi') {
            return (int) $card->student->study_program_id === (int) $scope->studyProgramId;
        }

        if ($role === 'dosen') {
            return $this->isCardAdvisor($card, $scope->lecturerId);
        }

        return false;
    }

    protected function ensureCanReopen(StudyPlanCard $card): void
    {
        if (! $this->canReopenPlan($card)) {
            abort(403, 'Anda tidak memiliki izin untuk membuka kembali KRS ini.');
        }
    }

    protected function canReopenPlan(StudyPlanCard $card): bool
    {
        $role = auth()->user()->role?->slug;

        if (! in_array($role, ['super-admin', 'admin', 'admin-akademik', 'admin-prodi'], true)) {
            return false;
        }

        if ($role === 'admin-prodi') {
            $scope = $this->scopeService->for(auth()->user());

            return (int) $card->student->study_program_id === (int) $scope->studyProgramId;
        }

        return true;
    }

    protected function isCardAdvisor(StudyPlanCard $card, ?int $lecturerId): bool
    {
        if ($lecturerId === null) {
            return false;
        }

        if ((int) $card->academic_advisor_id === (int) $lecturerId) {
            return true;
        }

        return $card->student->advisors->contains('id', $lecturerId);
    }
}
