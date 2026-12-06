<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClassTypeRequest;
use App\Services\ClassTypeService;

class ClassTypeController extends AcademicMasterController
{
    public function __construct(ClassTypeService $service)
    {
        parent::__construct($service);
    }

    protected function routeName(): string
    {
        return 'class-types';
    }

    protected function pageTitle(): string
    {
        return 'Jenis Kelas';
    }

    protected function pageDescription(): string
    {
        return 'Kelola jenis kelas seperti reguler, karyawan, dan internasional.';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'field' => 'code', 'type' => 'code'],
            ['label' => 'Nama Jenis Kelas', 'field' => 'name'],
            ['label' => 'Status', 'field' => 'is_active', 'type' => 'boolean'],
            ['label' => 'Dibuat', 'field' => 'created_at', 'type' => 'date'],
        ];
    }

    protected function fields(): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode Jenis Kelas', 'type' => 'text', 'col' => 4, 'required' => true, 'placeholder' => 'Contoh: REG'],
            ['name' => 'name', 'label' => 'Nama Jenis Kelas', 'type' => 'text', 'col' => 8, 'required' => true, 'placeholder' => 'Contoh: Reguler'],
            ['name' => 'is_active', 'label' => 'Aktifkan jenis kelas', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function store(ClassTypeRequest $request)
    {
        $this->service->create($this->validatedData($request));

        return $this->redirectAfterSave('Jenis kelas berhasil ditambahkan.');
    }

    public function update(ClassTypeRequest $request, int $id)
    {
        $this->service->update($id, $this->validatedData($request));

        return $this->redirectAfterSave('Jenis kelas berhasil diperbarui.');
    }
}
