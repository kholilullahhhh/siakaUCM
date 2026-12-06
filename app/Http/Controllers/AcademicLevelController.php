<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcademicLevelRequest;
use App\Services\AcademicLevelService;

class AcademicLevelController extends AcademicMasterController
{
    public function __construct(AcademicLevelService $service)
    {
        parent::__construct($service);
    }

    protected function routeName(): string
    {
        return 'academic-levels';
    }

    protected function pageTitle(): string
    {
        return 'Jenjang Akademik';
    }

    protected function pageDescription(): string
    {
        return 'Kelola jenjang pendidikan seperti D3, S1, S2, dan S3.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Nama Jenjang', 'field' => 'name'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
            ['label' => 'Dibuat', 'field' => 'created_at', 'type' => 'date'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode Jenjang', 'type' => 'text', 'col' => 4, 'required' => true, 'placeholder' => 'Contoh: S1'],
            ['name' => 'name', 'label' => 'Nama Jenjang', 'type' => 'text', 'col' => 8, 'required' => true, 'placeholder' => 'Contoh: Sarjana'],
            ['name' => 'is_active', 'label' => 'Aktifkan jenjang', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(AcademicLevelRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Jenjang akademik berhasil ditambahkan.');
    }

    public function update(AcademicLevelRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Jenjang akademik berhasil diperbarui.');
    }
}
