<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\EnforcesAcademicScope;
use App\Http\Requests\CourseRequest;
use App\Models\Course;
use App\Services\AcademicScopeService;
use App\Services\CourseService;
use App\Services\StudyProgramService;

class CourseController extends AcademicMasterController
{
    use EnforcesAcademicScope;

    public function __construct(
        protected CourseService $courseService,
        protected StudyProgramService $studyProgramService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($courseService);
    }

    protected function indexData()
    {
        return $this->courseService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'courses';
    }

    protected function pageTitle(): string
    {
        return 'Mata Kuliah';
    }

    protected function pageDescription(): string
    {
        return 'Kelola daftar mata kuliah, SKS, jenis, dan program studi pemiliknya.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Mata Kuliah', 'field' => 'name'],
            ['label' => 'Program Studi', 'field' => 'studyProgram.name'],
            ['label' => 'SKS', 'field' => 'sks', 'type' => 'number'],
            ['label' => 'Semester', 'field' => 'semester_recommended', 'type' => 'number'],
            ['label' => 'Jenis', 'field' => 'type', 'type' => 'badge', 'labels' => Course::TYPES],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        $scope = $this->scopeService->for(auth()->user());

        return [
            [
                'name' => 'study_program_id',
                'label' => 'Program Studi',
                'type' => 'select',
                'col' => 6,
                'options' => $this->studyProgramService->allForScope($scope)->pluck('name', 'id')->toArray(),
                'placeholder' => 'Mata kuliah universitas (tanpa prodi)',
                'help' => 'Kosongkan jika mata kuliah berlaku untuk semua program studi.',
            ],
            [
                'name' => 'type',
                'label' => 'Jenis Mata Kuliah',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => Course::TYPES,
                'placeholder' => 'Pilih jenis',
            ],
            ['name' => 'code', 'label' => 'Kode Mata Kuliah', 'type' => 'text', 'col' => 4, 'required' => true, 'placeholder' => 'Contoh: TI101'],
            ['name' => 'name', 'label' => 'Nama Mata Kuliah', 'type' => 'text', 'col' => 8, 'required' => true],
            ['name' => 'sks', 'label' => 'SKS', 'type' => 'number', 'col' => 3, 'required' => true, 'min' => 1, 'max' => 24],
            ['name' => 'semester_recommended', 'label' => 'Semester Disarankan', 'type' => 'number', 'col' => 3, 'min' => 1, 'max' => 8],
            ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'col' => 12, 'rows' => 3],
            ['name' => 'is_active', 'label' => 'Aktifkan mata kuliah', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(CourseRequest $request)
    {
        $data = $this->validatedData($request);
        $this->applyProgramScope($data);

        $this->courseService->create($data);

        return $this->redirectAfterSave('Mata kuliah berhasil ditambahkan.');
    }

    public function update(CourseRequest $request, int $id)
    {
        $course = $this->courseService->find($id);
        $this->ensureRecordInScope($course);

        $data = $this->validatedData($request);
        $this->applyProgramScope($data);

        $this->courseService->update($id, $data);

        return $this->redirectAfterSave('Mata kuliah berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->ensureRecordInScope($this->courseService->find($id));

        return parent::destroy($id);
    }

    protected function applyProgramScope(array &$data): void
    {
        $scope = $this->scopeService->for(auth()->user());

        if ($scope->all) {
            return;
        }

        if ($scope->studyProgramId !== null) {
            $data['study_program_id'] = $scope->studyProgramId;

            return;
        }

        abort(403, 'Anda tidak memiliki akses untuk mengubah mata kuliah.');
    }
}
