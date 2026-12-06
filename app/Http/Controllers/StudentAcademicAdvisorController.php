<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\StudentAcademicAdvisorRequest;
use App\Services\AcademicScopeService;
use App\Services\AcademicYearService;
use App\Services\LecturerService;
use App\Services\StudentAcademicAdvisorService;
use App\Services\StudentService;

class StudentAcademicAdvisorController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected StudentAcademicAdvisorService $advisorService,
        protected StudentService $studentService,
        protected LecturerService $lecturerService,
        protected AcademicYearService $academicYearService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($advisorService);
    }

    protected function indexData()
    {
        return $this->advisorService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'student-advisors';
    }

    protected function pageTitle(): string
    {
        return 'Dosen Wali';
    }

    protected function pageDescription(): string
    {
        return 'Tugaskan dosen wali untuk setiap mahasiswa per tahun akademik.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'NIM', 'field' => 'student.nim', 'type' => 'code'],
            ['label' => 'Mahasiswa', 'field' => 'student.name'],
            ['label' => 'Program Studi', 'field' => 'student.studyProgram.name'],
            ['label' => 'Dosen Wali', 'field' => 'lecturer.name'],
            ['label' => 'Tahun Akademik', 'field' => 'academicYear.code'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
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
                'name' => 'lecturer_id',
                'label' => 'Dosen Wali',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->lecturerService->allForScope($scope)
                    ->pluck('name', 'id')
                    ->toArray(),
                'placeholder' => 'Pilih dosen',
            ],
            [
                'name' => 'academic_year_id',
                'label' => 'Tahun Akademik',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->academicYearService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih tahun akademik',
            ],
            ['name' => 'is_active', 'label' => 'Aktifkan penugasan', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(StudentAcademicAdvisorRequest $request)
    {
        $data = $this->validatedData($request);
        $this->ensureRecordInScope($this->studentService->find((int) $data['student_id']));
        $this->ensureRecordInScope($this->lecturerService->find((int) $data['lecturer_id']));

        $this->advisorService->create($data);

        return $this->redirectAfterSave('Dosen wali berhasil ditugaskan.');
    }

    public function update(StudentAcademicAdvisorRequest $request, int $id)
    {
        $advisor = $this->advisorService->find($id);
        $this->ensureRecordInScope($advisor, 'student.study_program_id');

        $data = $this->validatedData($request);
        $this->ensureRecordInScope($this->studentService->find((int) $data['student_id']));
        $this->ensureRecordInScope($this->lecturerService->find((int) $data['lecturer_id']));

        $this->advisorService->update($id, $data);

        return $this->redirectAfterSave('Penugasan dosen wali berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $advisor = $this->advisorService->find($id);
        $this->ensureRecordInScope($advisor, 'student.study_program_id');

        return parent::destroy($id);
    }
}
