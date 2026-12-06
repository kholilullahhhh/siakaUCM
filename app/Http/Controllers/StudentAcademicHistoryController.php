<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\StudentAcademicHistoryRequest;
use App\Models\Student;
use App\Services\AcademicScopeService;
use App\Services\AcademicYearService;
use App\Services\SemesterService;
use App\Services\StudentAcademicHistoryService;
use App\Services\StudentService;
use App\Services\StudyProgramService;

class StudentAcademicHistoryController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected StudentAcademicHistoryService $historyService,
        protected StudentService $studentService,
        protected StudyProgramService $studyProgramService,
        protected AcademicYearService $academicYearService,
        protected SemesterService $semesterService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($historyService);
    }

    protected function indexData()
    {
        return $this->historyService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'student-histories';
    }

    protected function pageTitle(): string
    {
        return 'Riwayat Akademik';
    }

    protected function pageDescription(): string
    {
        return 'Catat riwayat status dan perpindahan program studi mahasiswa.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'NIM', 'field' => 'student.nim', 'type' => 'code'],
            ['label' => 'Mahasiswa', 'field' => 'student.name'],
            ['label' => 'Program Studi', 'field' => 'studyProgram.name'],
            ['label' => 'Tahun Akademik', 'field' => 'academicYear.code'],
            ['label' => 'Status', 'field' => 'status', 'type' => 'badge', 'labels' => Student::STATUSES],
            ['label' => 'Berlaku', 'field' => 'effective_date', 'type' => 'date'],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        return [
            [
                'name' => 'student_id',
                'label' => 'Mahasiswa',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->studentService->allForScope($scope)
                    ->mapWithKeys(fn ($student) => [
                        $student->id => $student->nim.' — '.$student->name,
                    ])
                    ->toArray(),
                'placeholder' => 'Pilih mahasiswa',
            ],
            [
                'name' => 'study_program_id',
                'label' => 'Program Studi',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->studyProgramService->allForScope($scope)->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih program studi',
            ],
            [
                'name' => 'academic_year_id',
                'label' => 'Tahun Akademik',
                'type' => 'select',
                'col' => 4,
                'options' => $this->academicYearService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Opsional',
            ],
            [
                'name' => 'semester_id',
                'label' => 'Semester',
                'type' => 'select',
                'col' => 4,
                'options' => $this->semesterService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Opsional',
            ],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'col' => 4, 'options' => Student::STATUSES, 'placeholder' => 'Tanpa perubahan status'],
            ['name' => 'decision_number', 'label' => 'Nomor Keputusan', 'type' => 'text', 'col' => 4],
            ['name' => 'effective_date', 'label' => 'Tanggal Berlaku', 'type' => 'date', 'col' => 4, 'required' => true],
            ['name' => 'notes', 'label' => 'Keterangan', 'type' => 'textarea', 'col' => 12, 'rows' => 3],
        ];
    }

    public function store(StudentAcademicHistoryRequest $request)
    {
        $data = $request->validated();
        $this->ensureRecordInScope($this->studentService->find((int) $data['student_id']));
        $this->ensureProgramInScope((int) $data['study_program_id']);

        $this->historyService->create($data);

        return $this->redirectAfterSave('Riwayat akademik berhasil ditambahkan.');
    }

    public function update(StudentAcademicHistoryRequest $request, int $id)
    {
        $history = $this->historyService->find($id);
        $this->ensureRecordInScope($history);

        $data = $request->validated();
        $this->ensureRecordInScope($this->studentService->find((int) $data['student_id']));
        $this->ensureProgramInScope((int) $data['study_program_id']);

        $this->historyService->update($id, $data);

        return $this->redirectAfterSave('Riwayat akademik berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->ensureRecordInScope($this->historyService->find($id));

        return parent::destroy($id);
    }
}
