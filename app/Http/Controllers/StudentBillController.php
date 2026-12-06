<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentBillRequest;
use App\Models\Student;
use App\Models\StudentBill;
use App\Services\AcademicScopeService;
use App\Services\BillingTypeService;
use App\Services\SemesterService;
use App\Services\StudentBillService;
use App\Services\StudentService;
use App\Services\StudyProgramService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StudentBillController extends AcademicMasterController
{
    public function __construct(
        protected StudentBillService $studentBillService,
        protected StudentService $studentService,
        protected SemesterService $semesterService,
        protected BillingTypeService $billingTypeService,
        protected StudyProgramService $studyProgramService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($studentBillService);
    }

    public function index()
    {
        $filters = [
            'search' => request('search'),
            'semester_id' => request('semester_id'),
            'status' => request('status'),
            'billing_type_id' => request('billing_type_id'),
        ];

        return view('pages.operations.student-bills-index', [
            'title' => $this->pageTitle(),
            'description' => $this->pageDescription(),
            'data' => $this->studentBillService->allForScope(
                $this->scopeService->for(auth()->user()),
                array_filter($filters, fn ($value) => $value !== null && $value !== '')
            ),
            'semesters' => $this->semesterService->all(),
            'billingTypes' => $this->billingTypeService->all(),
            'studyPrograms' => $this->studyProgramOptions(),
            'filterValues' => $filters,
            'canGenerate' => $this->canManageBills(),
        ]);
    }

    protected function indexData()
    {
        return $this->studentBillService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'student-bills';
    }

    protected function pageTitle(): string
    {
        return 'Tagihan Mahasiswa';
    }

    protected function pageDescription(): string
    {
        return 'Kelola tagihan mahasiswa per semester beserta status pembayarannya.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Mahasiswa', 'field' => 'student.name'],
            ['label' => 'Semester', 'field' => 'semester.name'],
            ['label' => 'Jenis', 'field' => 'billingType.name'],
            ['label' => 'Nominal', 'field' => 'amount', 'type' => 'number'],
            ['label' => 'Jatuh Tempo', 'field' => 'due_date', 'type' => 'date'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => StudentBill::STATUSES],
        ];
    }

    protected function fields(): array
    {
        return [
            [
                'name' => 'student_id',
                'label' => 'Mahasiswa',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->studentOptions()->mapWithKeys(fn ($student) => [$student->id => $student->nim.' — '.$student->name])->toArray(),
                'placeholder' => 'Pilih mahasiswa',
            ],
            [
                'name' => 'semester_id',
                'label' => 'Semester',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->semesterService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih semester',
            ],
            [
                'name' => 'billing_type_id',
                'label' => 'Jenis Tagihan',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->billingTypeService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih jenis tagihan',
            ],
            ['name' => 'amount', 'label' => 'Nominal (kosongkan untuk default)', 'type' => 'number', 'col' => 6, 'min' => 0, 'step' => '0.01'],
            ['name' => 'due_date', 'label' => 'Jatuh Tempo', 'type' => 'date', 'col' => 6],
            ['name' => 'status', 'label' => 'Status Awal', 'type' => 'select', 'col' => 6, 'options' => StudentBill::STATUSES, 'placeholder' => 'Belum dibayar (otomatis)'],
            ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'col' => 12, 'rows' => 2],
        ];
    }

    public function store(StudentBillRequest $request)
    {
        $this->ensureCanManageBills();
        $data = $request->validated();
        $this->ensureStudentVisible((int) $data['student_id']);

        try {
            $this->studentBillService->create($data, auth()->id());
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Tagihan mahasiswa berhasil ditambahkan.');
    }

    public function update(StudentBillRequest $request, int $id)
    {
        $this->ensureCanManageBills();
        $bill = $this->studentBillService->find($id);
        $this->ensureBillVisible($bill);

        $data = $request->validated();
        $this->ensureStudentVisible((int) $data['student_id']);

        try {
            $this->studentBillService->update($id, $data);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return $this->redirectAfterSave('Tagihan mahasiswa berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->ensureCanManageBills();
        $bill = $this->studentBillService->find($id);
        $this->ensureBillVisible($bill);

        return parent::destroy($id);
    }

    public function generate(Request $request)
    {
        $this->ensureCanManageBills();

        $validated = $request->validate([
            'semester_id' => ['required', 'integer', 'exists:semesters,id'],
            'billing_type_id' => ['required', 'integer', 'exists:billing_types,id'],
            'study_program_id' => ['nullable', 'integer', 'exists:study_programs,id'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
        ]);

        if (! empty($validated['study_program_id'])) {
            $scope = $this->scopeService->for(auth()->user());

            if (! $scope->all && $scope->roleSlug !== 'admin-keuangan'
                && (int) $scope->studyProgramId !== (int) $validated['study_program_id']) {
                abort(403, 'Generate tagihan berada di luar scope Anda.');
            }
        }

        try {
            $created = $this->studentBillService->generateForSemester($validated, auth()->id());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "{$created} tagihan baru berhasil dibuat.");
    }

    protected function studentOptions()
    {
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            return $this->studentService->all();
        }

        return $this->studentService->allForScope($scope);
    }

    protected function studyProgramOptions()
    {
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            return $this->studyProgramService->all();
        }

        return $this->studyProgramService->allForScope($scope);
    }

    protected function canManageBills(): bool
    {
        return in_array(auth()->user()->role?->slug, ['super-admin', 'admin', 'admin-akademik', 'admin-keuangan'], true);
    }

    protected function ensureCanManageBills(): void
    {
        if (! $this->canManageBills()) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola tagihan.');
        }
    }

    protected function ensureStudentVisible(int $studentId): void
    {
        $student = Student::with('studyProgram')->findOrFail($studentId);
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all || $scope->roleSlug === 'admin-keuangan') {
            return;
        }

        if ($scope->studentId !== null && (int) $scope->studentId === $studentId) {
            return;
        }

        if ($scope->studyProgramId !== null && (int) $student->study_program_id === (int) $scope->studyProgramId) {
            return;
        }

        if ($scope->facultyId !== null && (int) $student->studyProgram?->faculty_id === (int) $scope->facultyId) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke mahasiswa ini.');
    }

    protected function ensureBillVisible(StudentBill $bill): void
    {
        $this->ensureStudentVisible((int) $bill->student_id);
    }
}
