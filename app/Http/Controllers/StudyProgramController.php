<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudyProgramRequest;
use App\Services\AcademicLevelService;
use App\Services\AcademicScopeService;
use App\Services\FacultyService;
use App\Services\StudyProgramService;

class StudyProgramController extends AcademicMasterController
{
    public function __construct(
        protected StudyProgramService $studyProgramService,
        protected FacultyService $facultyService,
        protected AcademicLevelService $academicLevelService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($studyProgramService);
    }

    protected function indexData()
    {
        return $this->studyProgramService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'study-programs';
    }

    protected function pageTitle(): string
    {
        return 'Program Studi';
    }

    protected function pageDescription(): string
    {
        return 'Kelola program studi, fakultas induk, jenjang, dan akreditasinya.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Program Studi', 'field' => 'name'],
            ['label' => 'Fakultas', 'field' => 'faculty.name'],
            ['label' => 'Jenjang', 'field' => 'academicLevel.name'],
            ['label' => 'Akreditasi', 'field' => 'accreditation'],
            ['label' => 'Total SKS', 'field' => 'total_sks_required', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            [
                'name' => 'faculty_id',
                'label' => 'Fakultas',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->facultyService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih fakultas',
            ],
            [
                'name' => 'academic_level_id',
                'label' => 'Jenjang Akademik',
                'type' => 'select',
                'col' => 6,
                'required' => true,
                'options' => $this->academicLevelService->all()->pluck('name', 'id')->toArray(),
                'placeholder' => 'Pilih jenjang',
            ],
            ['name' => 'code', 'label' => 'Kode Program Studi', 'type' => 'text', 'col' => 4, 'required' => true, 'placeholder' => 'Contoh: TI'],
            ['name' => 'name', 'label' => 'Nama Program Studi', 'type' => 'text', 'col' => 8, 'required' => true],
            ['name' => 'head_name', 'label' => 'Nama Ketua Program Studi', 'type' => 'text', 'col' => 6],
            ['name' => 'accreditation', 'label' => 'Akreditasi', 'type' => 'text', 'col' => 3, 'placeholder' => 'Contoh: Baik Sekali'],
            ['name' => 'total_sks_required', 'label' => 'Total SKS Kelulusan', 'type' => 'number', 'col' => 3, 'min' => 1, 'max' => 300],
            ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'col' => 12, 'rows' => 3],
            ['name' => 'is_active', 'label' => 'Aktifkan program studi', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(StudyProgramRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Program studi berhasil ditambahkan.');
    }

    public function update(StudyProgramRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Program studi berhasil diperbarui.');
    }
}
