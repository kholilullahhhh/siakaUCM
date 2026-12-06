<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacultyRequest;
use App\Services\AcademicScopeService;
use App\Services\FacultyService;

class FacultyController extends AcademicMasterController
{
    public function __construct(
        protected FacultyService $facultyService,
        protected AcademicScopeService $scopeService
    ) {
        parent::__construct($facultyService);
    }

    protected function indexData()
    {
        return $this->facultyService->allForScope($this->scopeService->for(auth()->user()));
    }

    protected function routeName(): string
    {
        return 'faculties';
    }

    protected function pageTitle(): string
    {
        return 'Fakultas';
    }

    protected function pageDescription(): string
    {
        return 'Kelola data fakultas beserta pimpinan dan keterangannya.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Nama Fakultas', 'field' => 'name'],
            ['label' => 'Dekan', 'field' => 'dean_name'],
            ['label' => 'Prodi', 'field' => 'study_programs_count', 'type' => 'number'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode Fakultas', 'type' => 'text', 'col' => 4, 'required' => true, 'placeholder' => 'Contoh: FKIP'],
            ['name' => 'name', 'label' => 'Nama Fakultas', 'type' => 'text', 'col' => 8, 'required' => true, 'placeholder' => 'Nama lengkap fakultas'],
            ['name' => 'dean_name', 'label' => 'Nama Dekan', 'type' => 'text', 'col' => 6, 'placeholder' => 'Opsional'],
            ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea', 'col' => 12, 'rows' => 3],
            ['name' => 'is_active', 'label' => 'Aktifkan fakultas', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(FacultyRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Fakultas berhasil ditambahkan.');
    }

    public function update(FacultyRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Fakultas berhasil diperbarui.');
    }
}
